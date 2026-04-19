<?php
require_once __DIR__ . '/../config.php';

function get_db(): PDO {
    static $db = null;
    if ($db !== null) return $db;

    $dir = dirname(DB_PATH);
    if (!is_dir($dir)) mkdir($dir, 0755, true);

    $db = new PDO('sqlite:' . DB_PATH, null, null, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);

    $db->exec("PRAGMA journal_mode=WAL; PRAGMA foreign_keys=ON;");

    $db->exec("
        CREATE TABLE IF NOT EXISTS site_content (
            key        TEXT PRIMARY KEY,
            value      TEXT NOT NULL,
            updated_at TEXT NOT NULL DEFAULT (datetime('now'))
        );
        CREATE TABLE IF NOT EXISTS contact_submissions (
            id         INTEGER PRIMARY KEY AUTOINCREMENT,
            name       TEXT NOT NULL,
            email      TEXT NOT NULL,
            message    TEXT NOT NULL,
            read       INTEGER NOT NULL DEFAULT 0,
            created_at TEXT NOT NULL DEFAULT (datetime('now'))
        );
    ");

    // Seed defaults on first run
    $seed = $db->prepare("INSERT OR IGNORE INTO site_content (key, value) VALUES (?, ?)");

    $seed->execute(['contactInfo', json_encode([
        'email'    => 'jonah@onahjonah.xyz',
        'phone'    => '+234 901 517 0830',
        'location' => 'Nigeria (available remote)',
    ])]);

    $seed->execute(['impactStats', json_encode([
        ['value' => 10,   'suffix' => '+', 'label' => 'Years Shipping Software'],
        ['value' => 30,   'suffix' => '+', 'label' => 'Systems Delivered'],
        ['value' => 5000, 'suffix' => '+', 'label' => 'Developers & Learners Reached'],
        ['value' => 99.9, 'suffix' => '%', 'label' => 'Uptime on Production Systems'],
    ])]);

    $seed->execute(['heroContent', json_encode([
        'eyebrow'       => 'Software Engineer · Tech Founder · Nigeria',
        'firstName'     => 'JONAH',
        'lastName'      => 'ONAH',
        'availableText' => 'Available for New Projects',
        'bio'           => 'Building impactful technology for Africa and the world — from farm management systems to government platforms to developer education programs.',
        'coreStack'     => "Python · Django · React · PostgreSQL\nAWS · Docker · Node.js · Flutter",
    ])]);

    $seed->execute(['aboutContent', json_encode([
        'para1' => "I'm Jonah Onah, a Software Engineer and Tech Founder based in Nigeria. I build and scale web, mobile, and cloud applications that drive social and economic change across Africa.",
        'para2' => "I've spent the past decade turning ideas into software — from civic technology platforms that power government processes, to crowdfunding tools that help small businesses thrive, to learning management systems that train the next generation of African developers.",
        'para3' => "I'm passionate about technology that solves real problems, especially in education, agriculture, governance, and youth empowerment.",
    ])]);

    $seed->execute(['skillsContent', json_encode([
        ['category' => 'Backend',      'icon' => 'server',  'skills' => ['Python','Django','FastAPI','Node.js','Express','PHP','REST APIs']],
        ['category' => 'Frontend',     'icon' => 'monitor', 'skills' => ['React','Vue.js','Flutter','TypeScript','Tailwind CSS','HTML/CSS']],
        ['category' => 'Data & Cloud', 'icon' => 'cloud',   'skills' => ['PostgreSQL','MongoDB','Redis','Docker','AWS','Git','Linux']],
    ])]);

    $seed->execute(['projectsContent', json_encode([
        ['id'=>1,'name'=>'Gitako','tagline'=>'Smart Farm Management Platform',
         'stack'=>['Django','React','PostgreSQL','AWS'],
         'description'=>'A comprehensive farm management system built specifically for African smallholder farmers. Gitako digitizes agricultural operations, helping farmers plan, monitor, and optimize their farms from seed to harvest.',
         'features'=>['Farm Dashboard & Planning','Budget & Cost Management','Crop Monitoring & Alerts','Performance Analytics','Offline/Sync Support','Multi-channel Interfaces'],
         'link'=>'https://gitako.com','role'=>'Lead Software Engineer & Agritech Integrator'],
        ['id'=>2,'name'=>'HackathonAfrica','tagline'=>'Tech Talent Accelerator',
         'stack'=>['Django','Vue.js','PostgreSQL','WebRTC'],
         'description'=>'A flagship tech talent accelerator preparing young Africans for global software roles. The platform combines intensive training, mentorship, and real-world project experience.',
         'features'=>['Learning Management System','Project-based Curriculum','Mentor Matching','Progress Tracking','Community Forums','Job Placement Support'],
         'link'=>'https://africaplanfoundation.org','role'=>'Program Lead & Technical Architect'],
        ['id'=>3,'name'=>'ANA Dashboard','tagline'=>'Membership & Payment Platform',
         'stack'=>['Django','JavaScript','PostgreSQL','Stripe'],
         'description'=>'A Django-based membership and payment system for the Akilimo Nigeria Association. The platform manages member registrations, dues collection, and provides agronomic advisory services.',
         'features'=>['Member Management','Payment Processing','Agronomic Advisory','Reporting & Analytics','SMS Notifications','Multi-tier Access'],
         'link'=>'https://www.akilimonigeria.org','role'=>'Full-Stack Developer'],
        ['id'=>4,'name'=>'Abia GIS Portal','tagline'=>'Land Records Management System',
         'stack'=>['Django','Leaflet.js','PostgreSQL','PostGIS'],
         'description'=>'A GIS-based land records management system for the Abia State Government. The platform streamlines the process of generating Certificates of Occupancy and managing land documentation.',
         'features'=>['GIS Integration','Digital CofO Generation','Land Parcel Tracking','Document Management','Workflow Automation','Audit Trail'],
         'link'=>'#','role'=>'Technical Consultant & Lead Developer'],
    ])]);

    $seed->execute(['experienceContent', json_encode([
        ['title'=>'Software Engineer & Founder','company'=>'RutOna Linkages / AfricaPlan Foundation','period'=>'2022 – Present',
         'desc'=>'Product strategy, system design, and full-stack delivery across agritech, edtech, and govtech. Leading distributed teams and building scalable solutions that drive measurable social and economic impact.'],
        ['title'=>'Program Lead','company'=>'HackathonAfrica','period'=>'2020 – Present',
         'desc'=>'Designed and delivered curriculum, mentorship pipelines, and community infrastructure for early-career developers. Programs have reached thousands of aspiring tech professionals across Africa.'],
        ['title'=>'Technical Consultant','company'=>'Government & NGO Digital Systems','period'=>'2018 – Present',
         'desc'=>'Business analysis, GIS integrations, and secure record-keeping platforms for state governments and international organizations. Specializing in civic technology and digital transformation.'],
    ])]);

    $seed->execute(['servicesContent', json_encode([
        ['icon'=>'code-2',    'title'=>'Web & Mobile Development','desc'=>'Scalable, maintainable applications built with clean architecture and modern tech stacks — from MVP to production.'],
        ['icon'=>'cloud',     'title'=>'Cloud & DevOps',          'desc'=>'Deployment pipelines, CI/CD infrastructure, and cloud architecture designed for high availability and zero-downtime releases.'],
        ['icon'=>'lightbulb', 'title'=>'Product Strategy',        'desc'=>'From idea to roadmap — defining user needs, scoping MVPs, and aligning technical decisions with business outcomes.'],
        ['icon'=>'users',     'title'=>'Team Training',           'desc'=>'Hands-on training programs that upskill engineering teams in modern development practices, tooling, and workflows.'],
    ])]);

    $seed->execute(['sectionImages', json_encode([
        'hero'       => '',
        'about'      => '',
        'projects'   => '',
        'experience' => '',
        'services'   => '',
        'profile'    => '',
    ])]);

    return $db;
}

// ─── Content ──────────────────────────────────────────────────────────────────

function get_content(): array {
    $rows = get_db()->query("SELECT key, value FROM site_content")->fetchAll();
    $out  = [];
    foreach ($rows as $row) {
        $out[$row['key']] = json_decode($row['value'], true);
    }
    return $out;
}

function save_content(string $key, mixed $value): void {
    get_db()->prepare("
        INSERT INTO site_content (key, value, updated_at) VALUES (?, ?, datetime('now'))
        ON CONFLICT(key) DO UPDATE
            SET value = excluded.value, updated_at = excluded.updated_at
    ")->execute([$key, json_encode($value)]);
}

// ─── Submissions ──────────────────────────────────────────────────────────────

function get_submissions(): array {
    return get_db()
        ->query("SELECT * FROM contact_submissions ORDER BY created_at DESC")
        ->fetchAll();
}

function add_submission(string $name, string $email, string $message): void {
    get_db()
        ->prepare("INSERT INTO contact_submissions (name, email, message) VALUES (?, ?, ?)")
        ->execute([$name, $email, $message]);
}

function mark_read(int $id): void {
    get_db()->prepare("UPDATE contact_submissions SET read = 1 WHERE id = ?")->execute([$id]);
}

function delete_submission(int $id): void {
    get_db()->prepare("DELETE FROM contact_submissions WHERE id = ?")->execute([$id]);
}
