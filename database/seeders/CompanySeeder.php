<?php

namespace Database\Seeders;

use App\Models\College;
use App\Models\Company;
use Illuminate\Database\Seeder;

/**
 * Partner companies (host training establishments), all organisations that operate in the Philippines,
 * sorted by the colleges whose students they could host. Needs ProgramSeeder first (it creates the colleges).
 *
 * DEMO DATA. The organisations, their cities and a one-line description are real and generic. Everything about the
 * relationship with the school is made up for the demo and must be replaced with your own records:
 *   - the intern slots (capacity) and which colleges list the company as a partner,
 *   - the supervisor names (invented people, one demo login each; see ModuleDemoSeeder).
 * No contact details, agreements or ratings are seeded for real organisations. Enter those under Companies.
 */
class CompanySeeder extends Seeder
{
    /** [name, industry, city, work mode, slots, what it does, focus areas, colleges that partner with it] */
    private const COMPANIES = [
        // ---- Information and Communication Technology (CICT) ----
        ['Globe Telecom, Inc.', 'Telecommunications', 'Taguig City', 'Hybrid', 16, 'Telecommunications and digital services provider offering mobile, broadband and enterprise solutions.', ['Network Operations', 'Software Development', 'Data Analytics'], ['CICT']],
        ['PLDT Inc.', 'Telecommunications', 'Makati City', 'On-site', 16, 'Fixed-line, broadband and enterprise telecommunications provider.', ['Network Engineering', 'IT Support', 'Cybersecurity'], ['CICT']],
        ['Smart Communications, Inc.', 'Telecommunications', 'Makati City', 'Hybrid', 14, 'Mobile network operator providing wireless voice, data and digital services.', ['Mobile Applications', 'Network Operations', 'Customer Systems'], ['CICT']],
        ['Accenture in the Philippines', 'IT Services and Consulting', 'Metro Manila', 'Hybrid', 14, 'Global professional services company with technology, consulting and operations teams in the Philippines.', ['Application Development', 'Quality Assurance', 'Business Analysis'], ['CICT']],
        ['Department of Information and Communications Technology (DICT)', 'Government (ICT)', 'Quezon City', 'On-site', 12, 'National government agency that plans and oversees the country\'s ICT development.', ['IT Support', 'Cybersecurity', 'Systems Administration'], ['CICT']],
        ['Land Bank of the Philippines', 'Banking', 'Manila', 'On-site', 10, 'Government-owned bank serving farmers, fisherfolk and local governments.', ['Systems Support', 'Data Management', 'Digital Banking'], ['CICT', 'CBM']],
        ['BDO Unibank, Inc.', 'Banking', 'Makati City', 'Hybrid', 10, 'Universal bank offering retail, corporate and digital banking services.', ['Application Support', 'Data Analytics', 'Digital Banking'], ['CICT', 'CBM']],
        ['Cagayan Electric Power and Light Company (CEPALCO)', 'Electric Utility', 'Cagayan de Oro City', 'On-site', 12, 'Electric distribution utility serving Cagayan de Oro and nearby areas.', ['Information Systems', 'Electrical Operations', 'Metering'], ['CICT', 'CET']],
        ['Xavier University - Ateneo de Cagayan', 'Education', 'Cagayan de Oro City', 'On-site', 12, 'Jesuit university in Cagayan de Oro City.', ['IT Support', 'Teaching Assistance', 'Library and Records'], ['CICT', 'COE', 'CAHSS']],
        ['Central Mindanao University', 'Education', 'Maramag, Bukidnon', 'On-site', 12, 'State university in Musuan, Maramag, Bukidnon known for agriculture and the sciences.', ['IT Support', 'Agriculture', 'Teaching Assistance'], ['CICT', 'CAES', 'COE', 'CMNS']],
        ['Mindanao State University - Iligan Institute of Technology', 'Education', 'Iligan City', 'On-site', 12, 'State university in Iligan City with engineering, science and technology programs.', ['IT Support', 'Laboratory Work', 'Engineering'], ['CICT', 'CET', 'CMNS']],

        // ---- Teacher Education (COE) ----
        ['Department of Education - Region X (Northern Mindanao)', 'Government (Education)', 'Cagayan de Oro City', 'On-site', 12, 'Regional office of the Department of Education for Northern Mindanao.', ['Curriculum', 'Teaching Practice', 'Records'], ['COE']],
        ['DepEd Schools Division of Cagayan de Oro City', 'Government (Education)', 'Cagayan de Oro City', 'On-site', 12, 'Schools Division Office overseeing public schools in Cagayan de Oro City.', ['Teaching Practice', 'Curriculum', 'Learner Support'], ['COE']],
        ['DepEd Schools Division of Misamis Occidental', 'Government (Education)', 'Oroquieta City', 'On-site', 12, 'Schools Division Office overseeing public schools in Misamis Occidental.', ['Teaching Practice', 'Curriculum', 'Learner Support'], ['COE']],
        ['Misamis University', 'Education', 'Ozamiz City', 'On-site', 10, 'Private university in Ozamiz City.', ['Teaching Practice', 'Student Services', 'Library and Records'], ['COE']],
        ['Ateneo de Davao University', 'Education', 'Davao City', 'On-site', 8, 'Jesuit university in Davao City.', ['Teaching Practice', 'Student Services', 'Curriculum'], ['COE']],
        ['Notre Dame of Marbel University', 'Education', 'Koronadal City', 'On-site', 8, 'Catholic university in Koronadal City, South Cotabato.', ['Teaching Practice', 'Student Services', 'Curriculum'], ['COE']],
        ['Silliman University', 'Education', 'Dumaguete City', 'On-site', 8, 'Private university in Dumaguete City, Negros Oriental.', ['Teaching Practice', 'Student Services', 'Curriculum'], ['COE']],

        // ---- Agriculture and Environmental Science (CAES) ----
        ['Del Monte Philippines, Inc.', 'Agribusiness', 'Cagayan de Oro City', 'On-site', 12, 'Fresh and processed fruit producer with plantations and a cannery in Bukidnon and Misamis Oriental.', ['Crop Production', 'Agronomy', 'Quality Assurance'], ['CAES', 'CET']],
        ['Department of Agriculture - Regional Field Office 10', 'Government (Agriculture)', 'Cagayan de Oro City', 'On-site', 8, 'Regional field office of the Department of Agriculture in Northern Mindanao.', ['Extension Services', 'Crop Science', 'Livestock'], ['CAES']],
        ['DENR Region 10 (Northern Mindanao)', 'Government (Environment)', 'Cagayan de Oro City', 'On-site', 8, 'Regional office of the Department of Environment and Natural Resources for Northern Mindanao.', ['Environmental Monitoring', 'Forestry', 'GIS and Mapping'], ['CAES', 'CMNS']],
        ['Philippine Rice Research Institute (PhilRice)', 'Research', 'Science City of Muñoz', 'On-site', 6, 'Government research institute for rice science and technology.', ['Crop Research', 'Agronomy', 'Seed Production'], ['CAES']],
        ['International Rice Research Institute (IRRI)', 'Research', 'Los Baños, Laguna', 'On-site', 6, 'International research organization working on rice science.', ['Crop Research', 'Laboratory Work', 'Data Analysis'], ['CAES', 'CMNS']],
        ['Philippine Eagle Foundation', 'Conservation', 'Davao City', 'On-site', 4, 'Conservation organization protecting the Philippine eagle and its forest habitat.', ['Wildlife Conservation', 'Environmental Education', 'Field Research'], ['CAES']],

        // ---- Engineering and Technology (CET) ----
        ['Holcim Philippines, Inc.', 'Cement Manufacturing', 'Lugait, Misamis Oriental', 'On-site', 10, 'Cement and building-materials manufacturer with a plant in Lugait, Misamis Oriental.', ['Plant Operations', 'Quality Control', 'Maintenance'], ['CET']],
        ['Philippine Sinter Corporation', 'Manufacturing', 'Villanueva, Misamis Oriental', 'On-site', 8, 'Sinter plant for the steel industry in the PHIVIDEC Industrial Estate, Misamis Oriental.', ['Plant Operations', 'Electrical Maintenance', 'Process Control'], ['CET']],
        ['Aboitiz Power Corporation', 'Power Generation', 'Taguig City', 'On-site', 10, 'Power generation company of the Aboitiz Group.', ['Power Plant Operations', 'Electrical Engineering', 'Maintenance'], ['CET']],
        ['Department of Public Works and Highways (DPWH)', 'Government (Infrastructure)', 'Manila', 'On-site', 12, 'National agency responsible for roads, bridges and flood-control infrastructure.', ['Construction Supervision', 'Surveying', 'Quantity Takeoff'], ['CET']],
        ['DMCI Holdings, Inc.', 'Construction and Real Estate', 'Makati City', 'On-site', 8, 'Holding company with construction, real-estate and power businesses.', ['Construction Management', 'Site Engineering', 'Estimating'], ['CET']],
        ['Toyota Motor Philippines Corporation', 'Automotive', 'Santa Rosa, Laguna', 'On-site', 8, 'Vehicle assembler and distributor with a manufacturing plant in Santa Rosa, Laguna.', ['Automotive Technology', 'Assembly', 'Quality Control'], ['CET']],
        ['Analog Devices, Inc. (Philippines)', 'Electronics Manufacturing', 'General Trias, Cavite', 'On-site', 6, 'Semiconductor manufacturer with a plant in General Trias, Cavite.', ['Electronics Testing', 'Process Engineering', 'Equipment Maintenance'], ['CET']],
        ['Texas Instruments (Philippines)', 'Electronics Manufacturing', 'Baguio City', 'On-site', 6, 'Semiconductor manufacturer with a plant in Baguio City.', ['Electronics Testing', 'Process Engineering', 'Equipment Maintenance'], ['CET']],
        ['San Miguel Corporation', 'Food, Beverage and Energy', 'Mandaluyong City', 'On-site', 10, 'Diversified conglomerate in food and beverage, energy and infrastructure.', ['Food Technology', 'Plant Operations', 'Quality Assurance'], ['CET', 'CBM']],
        ['Universal Robina Corporation', 'Food Manufacturing', 'Quezon City', 'On-site', 8, 'Food and beverage manufacturer.', ['Food Technology', 'Quality Assurance', 'Production'], ['CET']],

        // ---- Business Administration and Management (CBM) ----
        ['Seda Centrio', 'Hotel', 'Cagayan de Oro City', 'On-site', 8, 'Hotel in Centrio, Cagayan de Oro City.', ['Front Office', 'Food and Beverage', 'Housekeeping'], ['CBM']],
        ['Limketkai Luxe Hotel', 'Hotel', 'Cagayan de Oro City', 'On-site', 6, 'Hotel at Limketkai Center, Cagayan de Oro City.', ['Front Office', 'Food and Beverage', 'Events'], ['CBM']],
        ['Limketkai Center, Inc.', 'Retail and Property', 'Cagayan de Oro City', 'On-site', 8, 'Shopping and lifestyle center in Cagayan de Oro City.', ['Marketing', 'Leasing', 'Operations'], ['CBM']],
        ['Marco Polo Davao', 'Hotel', 'Davao City', 'On-site', 8, 'Hotel in Davao City.', ['Front Office', 'Food and Beverage', 'Guest Relations'], ['CBM']],
        ['Waterfront Insular Hotel Davao', 'Hotel and Resort', 'Davao City', 'On-site', 6, 'Resort hotel in Lanang, Davao City.', ['Front Office', 'Food and Beverage', 'Events'], ['CBM']],
        ['Pearl Farm Beach Resort', 'Resort', 'Island Garden City of Samal', 'On-site', 5, 'Beach resort on Samal Island, Davao del Norte.', ['Guest Relations', 'Tours and Activities', 'Food and Beverage'], ['CBM']],
        ['Shangri-La The Fort, Manila', 'Hotel', 'Taguig City', 'On-site', 6, 'Hotel in Bonifacio Global City, Taguig.', ['Front Office', 'Food and Beverage', 'Events'], ['CBM']],
        ['Jollibee Foods Corporation', 'Food Service', 'Pasig City', 'On-site', 10, 'Fast-food and restaurant company.', ['Operations', 'Marketing', 'Supply Chain'], ['CBM']],
        ['SM Investments Corporation', 'Retail, Banking and Property', 'Pasay City', 'On-site', 10, 'Conglomerate with retail, banking and property businesses.', ['Marketing', 'Operations', 'Accounting'], ['CBM']],

        // ---- Mathematics and Natural Sciences (CMNS) ----
        ['DOST-PAGASA', 'Government (Science)', 'Quezon City', 'On-site', 6, 'National weather, climate and astronomical services agency.', ['Data Analysis', 'Meteorology', 'Modeling'], ['CMNS']],
        ['DOST-PHIVOLCS', 'Government (Science)', 'Quezon City', 'On-site', 6, 'Government agency monitoring volcanoes, earthquakes and tsunamis.', ['Data Analysis', 'Geophysics', 'Monitoring'], ['CMNS']],
        ['Philippine Statistics Authority', 'Government (Statistics)', 'Quezon City', 'On-site', 8, 'National statistics agency.', ['Statistics', 'Data Processing', 'Survey Operations'], ['CMNS']],
        ['DOST Regional Office X (Northern Mindanao)', 'Government (Science)', 'Cagayan de Oro City', 'On-site', 6, 'Regional office of the Department of Science and Technology for Northern Mindanao.', ['Research Support', 'Data Analysis', 'Laboratory Work'], ['CMNS']],
        ['Research Institute for Tropical Medicine (RITM)', 'Health Research', 'Muntinlupa City', 'On-site', 5, 'Government research institute for tropical and infectious diseases.', ['Laboratory Work', 'Microbiology', 'Research Support'], ['CMNS']],
        ['Philippine Genome Center', 'Research', 'Quezon City', 'On-site', 5, 'Genomics research center of the University of the Philippines.', ['Laboratory Work', 'Bioinformatics', 'Research Support'], ['CMNS']],
        ['Bangko Sentral ng Pilipinas', 'Central Bank', 'Manila', 'On-site', 6, 'The country\'s central bank.', ['Statistics', 'Economic Research', 'Data Analysis'], ['CMNS', 'CBM']],

        // ---- Arts, Humanities and Social Sciences (CAHSS) ----
        ['GMA Network, Inc.', 'Media', 'Quezon City', 'On-site', 6, 'Television and radio broadcaster.', ['News and Public Affairs', 'Writing', 'Research'], ['CAHSS']],
        ['ABS-CBN Corporation', 'Media', 'Quezon City', 'On-site', 6, 'Media and entertainment company.', ['News and Public Affairs', 'Writing', 'Research'], ['CAHSS']],
        ['Rappler', 'Media', 'Pasig City', 'Hybrid', 4, 'Online news organization.', ['Reporting', 'Writing', 'Fact-checking'], ['CAHSS']],
        ['Philippine Daily Inquirer', 'Media', 'Makati City', 'On-site', 4, 'Daily newspaper and news publisher.', ['Reporting', 'Editing', 'Research'], ['CAHSS']],
        ['Philippine News Agency', 'Media', 'Quezon City', 'On-site', 4, 'State news agency.', ['Reporting', 'Writing', 'Translation'], ['CAHSS']],
        ['Commission on Elections (COMELEC)', 'Government', 'Manila', 'On-site', 6, 'Constitutional commission that runs the country\'s elections.', ['Public Administration', 'Research', 'Voter Education'], ['CAHSS']],
        ['Commission on Human Rights', 'Government', 'Quezon City', 'On-site', 4, 'Independent commission on human rights.', ['Research', 'Advocacy', 'Documentation'], ['CAHSS']],
        ['National Commission for Culture and the Arts', 'Government', 'Manila', 'On-site', 4, 'Government agency for culture and the arts.', ['Cultural Programs', 'Writing', 'Documentation'], ['CAHSS']],
        ['Office of the Ombudsman', 'Government', 'Quezon City', 'On-site', 4, 'Government anti-corruption office.', ['Public Administration', 'Research', 'Documentation'], ['CAHSS']],
    ];

    /** Invented supervisors, one per company (demo logins are made in ModuleDemoSeeder) */
    private const FIRST = ['Ramon', 'Jenna', 'Albert', 'Vera', 'Nico', 'Bea', 'Carlo', 'Marites', 'Joel', 'Leah', 'Dennis', 'Grace', 'Rodel', 'Cherry', 'Ferdie', 'Lorna', 'Arnel', 'Michelle', 'Ronnie', 'Aileen'];
    private const LAST  = ['Diaz', 'Cruz', 'Tan', 'Santos', 'Reyes', 'Ignacio', 'Garcia', 'Mendoza', 'Torres', 'Flores', 'Ramos', 'Aquino', 'Bautista', 'Navarro', 'Castro', 'Soriano', 'Pascual'];

    /** Extra slots on top of the listed ones, so there is something to apply to after the demo students are placed */
    private const OPEN_HEADROOM = 2;

    public function run(): void
    {
        $colleges = College::pluck('id', 'code');

        foreach (self::COMPANIES as $i => [$name, $industry, $city, $mode, $slots, $about, $focus, $codes]) {
            $company = Company::updateOrCreate(['name' => $name], [
                'industry'        => $industry,
                'city'            => $city,
                'work_mode'       => $mode,
                'capacity'        => $slots + self::OPEN_HEADROOM,   // a few places stay open after the demo interns are placed
                'about'           => $about,
                'focus'           => $focus,
                // distinct full names: the pairs only repeat after 340 companies
                'supervisor_name' => self::FIRST[$i % count(self::FIRST)] . ' ' . self::LAST[($i * 3) % count(self::LAST)],
            ]);

            // Partner of every college that could send interns there (skips a college that has not been created)
            $company->colleges()->syncWithoutDetaching($colleges->only($codes)->values()->all());
        }
    }
}
