<?php

namespace App\Http\Controllers;

use App\Models\College;
use App\Models\Setting;
use App\Support\Audit;
use App\Support\Files;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * The two logos printed on accomplishment reports:
 *  - the university (UNM) logo, uploaded by the administrator (a system setting)
 *  - the college logo, uploaded by that college's coordinator (part of the college profile)
 */
class BrandingController extends Controller
{
    private const RULES = ['required', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'];   // no SVG: it can carry scripts

    /** Used by every signed-in role, so each student's report can show both logos */
    public function schoolLogo()
    {
        return $this->send(Setting::get('school_logo_path'));
    }

    public function collegeLogo(College $college)
    {
        return $this->send($college->logo_path);
    }

    // ---- Administrator: university logo ------------------------------------------------

    public function storeSchoolLogo(Request $request)
    {
        $request->validate(['logo' => self::RULES], ['logo.image' => 'Upload a PNG, JPG or WebP image.', 'logo.max' => 'The logo must be 2 MB or smaller.']);

        $this->forget(Setting::get('school_logo_path'));
        Setting::set('school_logo_path', Files::store($request->file('logo'), 'branding'));
        Audit::record('settings', 'update', 'Changed the university logo', $request->user(), $request);

        return back()->with('status', 'University logo saved.');
    }

    public function destroySchoolLogo(Request $request)
    {
        $this->forget(Setting::get('school_logo_path'));
        Setting::set('school_logo_path', null);
        Audit::record('settings', 'update', 'Removed the university logo', $request->user(), $request);

        return back()->with('status', 'University logo removed.');
    }

    // ---- Coordinator: college profile --------------------------------------------------

    public function collegeProfile(Request $request)
    {
        return view('coordinator.college.profile', ['college' => $this->ownCollege($request)]);
    }

    public function storeCollegeLogo(Request $request)
    {
        $college = $this->ownCollege($request);
        $request->validate(['logo' => self::RULES], ['logo.image' => 'Upload a PNG, JPG or WebP image.', 'logo.max' => 'The logo must be 2 MB or smaller.']);

        $this->forget($college->logo_path);
        $college->update(['logo_path' => Files::store($request->file('logo'), 'branding')]);
        Audit::record('college', 'update', "Changed the logo of {$college->name}", $request->user(), $request);

        return back()->with('status', 'College logo saved.');
    }

    public function destroyCollegeLogo(Request $request)
    {
        $college = $this->ownCollege($request);
        $this->forget($college->logo_path);
        $college->update(['logo_path' => null]);
        Audit::record('college', 'update', "Removed the logo of {$college->name}", $request->user(), $request);

        return back()->with('status', 'College logo removed.');
    }

    // ---- helpers -----------------------------------------------------------------------

    private function ownCollege(Request $request): College
    {
        $college = $request->user()->college;
        abort_unless($college, 403, 'Your account is not assigned to a college yet. Ask the administrator to assign one.');

        return $college;
    }

    private function send(?string $path)
    {
        abort_unless($path && ($disk = Files::diskFor($path)), 404);

        return response()->file(Storage::disk($disk)->path($path), [
            'Content-Type'           => mime_content_type(Storage::disk($disk)->path($path)) ?: 'image/png',
            'Cache-Control'          => 'private, max-age=300',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function forget(?string $path): void
    {
        if ($path && ($disk = Files::diskFor($path))) {
            Storage::disk($disk)->delete($path);
        }
    }
}
