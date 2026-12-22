<?php

namespace App\Http\Middleware;

use App\Support\Audit;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Records every successful change made by a signed-in user (anything that is not a plain page view):
 * document uploads and reviews, attendance, evaluations, approvals, placements, user changes and so on.
 * Only the names of the fields that matter are stored, never passwords or file contents.
 */
class AuditRequests
{
    /** route name => [event, what happened] */
    private const LABELS = [
        'requirements.store'          => ['create', 'Created a requirement'],
        'requirements.update'         => ['update', 'Updated a requirement'],
        'requirements.destroy'        => ['delete', 'Deleted a requirement'],
        'requirements.record'         => ['create', 'Recorded a document for a student'],
        'requirements.review'         => ['review', 'Reviewed a submitted document'],
        'student.requirements.store'  => ['create', 'Uploaded a requirement document'],
        'student.attendance.clock'    => ['attendance', 'Clocked in or out'],
        'student.attendance.corrections.store' => ['create', 'Requested an attendance correction'],
        'supervisor.corrections.decide'       => ['attendance', 'Decided on an attendance correction'],
        'student.tasks.submit'        => ['create', 'Submitted weekly task proof'],
        'student.companies.apply'     => ['create', 'Applied to a company'],
        'student.progress.catchup'    => ['create', 'Sent a catch-up plan'],
        'student.plan.store'          => ['create', 'Started an action plan'],
        'student.plan.abandon'        => ['update', 'Closed their action plan'],
        'student.plan.items.done'     => ['update', 'Marked a plan action as done'],
        'student.tasks.reschedule'    => ['create', 'Asked to move a task due date'],
        'student.restdays.store'      => ['create', 'Asked to work on a rest day'],
        'supervisor.restdays.decide'  => ['approval', 'Decided on a rest-day work request'],
        'admin.holidays.store'        => ['create', 'Added a holiday'],
        'admin.holidays.destroy'      => ['delete', 'Removed a holiday'],
        'admin.holidays.seed'         => ['update', 'Added the standard holidays of a year'],
        'supervisor.reschedules.decide' => ['approval', 'Decided on a due date request'],
        'plans.decide'                => ['approval', 'Decided on an action plan'],
        'plans.close'                 => ['update', 'Closed an action plan'],
        'plans.require'               => ['update', 'Added a required action to a plan'],
        'plans.items.confirm'         => ['approval', 'Confirmed a plan action'],
        'supervisor.attendance.verify'=> ['attendance', 'Verified attendance'],
        'supervisor.attendance.flag'  => ['attendance', 'Flagged an attendance log'],
        'supervisor.attendance.reset' => ['attendance', 'Reset an attendance log to pending'],
        'supervisor.evaluations.save' => ['evaluation', 'Saved or submitted an evaluation'],
        'supervisor.evaluations.sign' => ['evaluation', 'Signed an evaluation with a PNPKI certificate'],
        'supervisor.applications.decide' => ['approval', 'Decided on an application'],
        'supervisor.assigntasks.store'   => ['create', 'Assigned weekly tasks'],
        'supervisor.assigntasks.review'  => ['approval', 'Reviewed weekly task proof'],
        'supervisor.assigntasks.destroy' => ['delete', 'Removed a weekly task'],
        'supervisor.assigntasks.fixed'   => ['update', 'Locked or unlocked a task deadline'],
        'placements.store'            => ['create', 'Placed a student at a company'],
        'placements.update'           => ['update', 'Updated a placement'],
        'monitoring.risk'             => ['update', 'Changed a student\'s risk level'],
        'students.store'              => ['create', 'Created a student'],
        'students.update'             => ['update', 'Updated a student'],
        'students.destroy'            => ['delete', 'Deleted a student'],
        'completion.complete'         => ['approval', 'Marked OJT as completed'],
        'completion.reopen'           => ['update', 'Reopened a completed OJT record'],
        'admin.users.store'           => ['create', 'Created a user account'],
        'admin.users.update'          => ['update', 'Updated a user account'],
        'admin.users.destroy'         => ['delete', 'Deleted a user account'],
        'admin.colleges.store'        => ['create', 'Created a college'],
        'admin.colleges.update'       => ['update', 'Updated a college'],
        'admin.colleges.destroy'      => ['delete', 'Deleted a college'],
        'admin.programs.store'        => ['create', 'Created a program'],
        'admin.programs.update'       => ['update', 'Updated a program'],
        'admin.programs.destroy'      => ['delete', 'Deleted a program'],
        'admin.settings.update'       => ['update', 'Changed system settings'],
        'evaluation-form.update' => ['update', 'Changed the evaluation form'],
        'evaluation-form.reset' => ['update', 'Reset the evaluation form to ITIP-3'],
        'companies.store'             => ['create', 'Created a company'],
        'companies.update'            => ['update', 'Updated a company'],
        'companies.destroy'           => ['delete', 'Deleted a company'],
        'monitoring-reports.store'    => ['create', 'Submitted a monitoring report'],
        'monitoring-reports.destroy'  => ['delete', 'Deleted a monitoring report'],
        'admin.students.import.store' => ['create', 'Imported eligible students from a CSV file'],
        'admin.settings.test-email'   => ['update', 'Sent a test email'],
        'admin.settings.send-reminders' => ['update', 'Sent reminder emails now'],
        'admin.backups.store'         => ['create', 'Created a data backup'],
        'admin.backups.restore'       => ['update', 'Restored data from a backup'],
        'admin.backups.destroy'       => ['delete', 'Deleted a backup file'],
        'account.password.update'     => ['security', 'Changed their password'],
        'notes.store'                 => ['create', 'Added a progress note'],
        'notes.destroy'               => ['delete', 'Deleted a progress note'],
        'schedule.store'              => ['create', 'Added a schedule event'],
        'schedule.update'             => ['update', 'Edited a schedule event'],
        'schedule.destroy'            => ['delete', 'Deleted a schedule event'],
        'evaluations.remind'          => ['update', 'Sent evaluation reminders'],
    ];

    private const KEEP = ['decision', 'status', 'role', 'plan', 'risk_level', 'recommend', 'submit', 'term'];

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($request->isMethodSafe() || ! $request->user() || $response->getStatusCode() >= 400) {
            return $response;
        }

        $name = $request->route()?->getName();
        if (! $name || in_array($name, ['login.store', 'logout', 'password.email', 'password.update', 'student.notifications.read', 'inbox.read'], true)) {
            return $response;
        }

        [$event, $text] = self::LABELS[$name] ?? ['update', ucfirst(str_replace(['.', '_'], ' ', $name))];

        $subject = collect($request->route()->parameters())->first(fn ($p) => $p instanceof Model);
        $details = collect($request->only(self::KEEP))->filter(fn ($v) => is_scalar($v))->all();
        if ($request->has('ids') && is_array($request->input('ids'))) {
            $details['count'] = count($request->input('ids'));
        }

        Audit::record($event, $name, $text, $request->user(), $request, $subject, $details);

        return $response;
    }
}
