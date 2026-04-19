<?php
session_start();
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

// ─── Contact form AJAX ────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'contact') {
    header('Content-Type: application/json');
    if (!verify_csrf()) { echo json_encode(['error' => 'Invalid request']); exit; }
    $name    = trim($_POST['name']    ?? '');
    $email   = trim($_POST['email']   ?? '');
    $message = trim($_POST['message'] ?? '');
    if (!$name || !$email || !filter_var($email, FILTER_VALIDATE_EMAIL) || !$message) {
        echo json_encode(['error' => 'Please fill in all fields correctly.']); exit;
    }
    add_submission($name, $email, $message);
    echo json_encode(['success' => true]); exit;
}

// ─── Load DB content ──────────────────────────────────────────────────────────
$content      = get_content();
$contact_info = $content['contactInfo'] ?? ['email' => 'jonah@onahjonah.xyz', 'phone' => '+234 901 517 0830', 'location' => 'Nigeria (available remote)'];
$impact_stats = $content['impactStats'] ?? [
    ['value' => 10,   'suffix' => '+', 'label' => 'Years Shipping Software'],
    ['value' => 30,   'suffix' => '+', 'label' => 'Systems Delivered'],
    ['value' => 5000, 'suffix' => '+', 'label' => 'Developers Reached'],
    ['value' => 99.9, 'suffix' => '%', 'label' => 'Production Uptime'],
];

$hero_content = $content['heroContent'] ?? [
    'eyebrow'       => 'Software Engineer · Tech Founder · Nigeria',
    'firstName'     => 'JONAH',
    'lastName'      => 'ONAH',
    'availableText' => 'Available for New Projects',
    'bio'           => 'Building impactful technology for Africa and the world — from farm management systems to government platforms to developer education programs.',
    'coreStack'     => "Python · Django · React · PostgreSQL\nAWS · Docker · Node.js · Flutter",
];

$about_content = $content['aboutContent'] ?? [
    'para1' => "I'm Jonah Onah, a Software Engineer and Tech Founder based in Nigeria. I build and scale web, mobile, and cloud applications that drive social and economic change across Africa.",
    'para2' => "I've spent the past decade turning ideas into software — from civic technology platforms that power government processes, to crowdfunding tools that help small businesses thrive, to learning management systems that train the next generation of African developers.",
    'para3' => "I'm passionate about technology that solves real problems, especially in education, agriculture, governance, and youth empowerment.",
];

$section_images = $content['sectionImages'] ?? [];

// ─── DB-driven data (with hardcoded fallbacks) ─────────────────────────────────
$projects = $content['projectsContent'] ?? [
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
];

$socials = [
    ['href'=>'https://www.linkedin.com/in/jonah-onah/','icon'=>'linkedin','label'=>'LinkedIn'],
    ['href'=>'https://github.com/ojsys','icon'=>'github','label'=>'GitHub'],
    ['href'=>'https://twitter.com','icon'=>'twitter','label'=>'Twitter'],
];

$experience = $content['experienceContent'] ?? [
    ['title'=>'Software Engineer & Founder','company'=>'RutOna Linkages / AfricaPlan Foundation','period'=>'2022 – Present',
     'desc'=>'Product strategy, system design, and full-stack delivery across agritech, edtech, and govtech. Leading distributed teams and building scalable solutions that drive measurable social and economic impact.'],
    ['title'=>'Program Lead','company'=>'HackathonAfrica','period'=>'2020 – Present',
     'desc'=>'Designed and delivered curriculum, mentorship pipelines, and community infrastructure for early-career developers. Programs have reached thousands of aspiring tech professionals across Africa.'],
    ['title'=>'Technical Consultant','company'=>'Government & NGO Digital Systems','period'=>'2018 – Present',
     'desc'=>'Business analysis, GIS integrations, and secure record-keeping platforms for state governments and international organizations. Specializing in civic technology and digital transformation.'],
];

$services = $content['servicesContent'] ?? [
    ['icon'=>'code-2','title'=>'Web & Mobile Development','desc'=>'Scalable, maintainable applications built with clean architecture and modern tech stacks — from MVP to production.'],
    ['icon'=>'cloud','title'=>'Cloud & DevOps','desc'=>'Deployment pipelines, CI/CD infrastructure, and cloud architecture designed for high availability and zero-downtime releases.'],
    ['icon'=>'lightbulb','title'=>'Product Strategy','desc'=>'From idea to roadmap — defining user needs, scoping MVPs, and aligning technical decisions with business outcomes.'],
    ['icon'=>'users','title'=>'Team Training','desc'=>'Hands-on training programs that upskill engineering teams in modern development practices, tooling, and workflows.'],
];

$skills = $content['skillsContent'] ?? [
    ['category' => 'Backend',      'icon' => 'server',  'skills' => ['Python','Django','FastAPI','Node.js','Express','PHP','REST APIs']],
    ['category' => 'Frontend',     'icon' => 'monitor', 'skills' => ['React','Vue.js','Flutter','TypeScript','Tailwind CSS','HTML/CSS']],
    ['category' => 'Data & Cloud', 'icon' => 'cloud',   'skills' => ['PostgreSQL','MongoDB','Redis','Docker','AWS','Git','Linux']],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="Jonah Onah — Software Engineer & Tech Founder building impactful technology for Africa and the world.">
  <title>Jonah Onah · Software Engineer</title>

  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    tailwind.config = {
      theme: {
        extend: {
          fontFamily: {
            display: ['Sora', 'sans-serif'],
            body:    ['Inter', 'sans-serif'],
            mono:    ['"IBM Plex Mono"', 'monospace'],
          },
        },
      },
    };
  </script>
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="antialiased">

<!-- ─── Navigation ─────────────────────────────────────────────────────────── -->
<nav id="main-nav">
  <div class="nav-inner">
    <a href="#" class="nav-logo">Jonah<span>.</span></a>

    <div class="nav-links">
      <?php foreach (['about'=>'About','skills'=>'Skills','projects'=>'Work','experience'=>'Experience','contact'=>'Contact'] as $id=>$label): ?>
      <button data-nav="#<?= $id ?>" class="nav-link"><?= $label ?></button>
      <?php endforeach; ?>
    </div>

    <div style="display:flex;align-items:center;gap:1rem">
      <a href="#contact" data-nav="#contact" class="btn-hire">Hire Me</a>
      <button id="burger-btn" aria-label="Open menu">
        <i data-lucide="menu" style="width:18px;height:18px"></i>
      </button>
    </div>
  </div>
</nav>

<!-- Mobile Menu -->
<div id="mobile-menu">
  <button id="menu-close" aria-label="Close menu">
    <i data-lucide="x" style="width:18px;height:18px"></i>
  </button>
  <?php foreach (['about'=>'About','skills'=>'Skills','projects'=>'Work','experience'=>'Experience','contact'=>'Contact'] as $id=>$label): ?>
  <button data-nav="#<?= $id ?>" class="mobile-nav-link"><?= $label ?></button>
  <?php endforeach; ?>
</div>

<!-- ─── Hero ────────────────────────────────────────────────────────────────── -->
<section id="hero">
  <div class="hero-bg"<?php if (!empty($section_images['hero'])): ?> style="background-image:url('<?= e($section_images['hero']) ?>');background-size:cover;background-position:center;opacity:0.18"<?php endif; ?>></div>
  <div class="hero-grid"></div>

  <div class="hero-inner container">
    <div class="hero-grid-container">

      <!-- Left content -->
      <div style="max-width:640px">
        <div class="hero-available">
          <span class="available-dot"></span>
          <?= e($hero_content['availableText']) ?>
        </div>

        <p class="hero-eyebrow"><?= e($hero_content['eyebrow']) ?></p>

        <h1 class="hero-name">
          <span class="hero-name-line"><?= e($hero_content['firstName']) ?></span>
          <span class="hero-name-line gradient-text"><?= e($hero_content['lastName']) ?></span>
        </h1>

        <p class="hero-bio">
          <?= e($hero_content['bio']) ?>
        </p>

        <div class="hero-actions">
          <button data-nav="#projects" class="btn-primary">
            View My Work
            <i data-lucide="arrow-right" style="width:17px;height:17px"></i>
          </button>
          <button data-nav="#contact" class="btn-outline">
            Get in Touch
            <i data-lucide="mail" style="width:17px;height:17px"></i>
          </button>
        </div>

        <div class="hero-social">
          <?php foreach ($socials as $s): ?>
          <a href="<?= e($s['href']) ?>" target="_blank" rel="noopener noreferrer"
             aria-label="<?= e($s['label']) ?>" class="icon-btn">
            <i data-lucide="<?= e($s['icon']) ?>" style="width:17px;height:17px"></i>
          </a>
          <?php endforeach; ?>
          <a href="mailto:<?= e($contact_info['email']) ?>" aria-label="Email" class="icon-btn">
            <i data-lucide="mail" style="width:17px;height:17px"></i>
          </a>
        </div>
      </div>

      <!-- Right: stats card (desktop only via CSS) -->
      <div class="hero-card" style="display:none">
        <?php if (!empty($section_images['profile'])): ?>
        <div style="display:flex;justify-content:center;margin-bottom:1.25rem">
          <img src="<?= e($section_images['profile']) ?>"
               alt="Profile" style="width:80px;height:80px;border-radius:50%;object-fit:cover;border:2px solid rgba(255,255,255,0.15)">
        </div>
        <?php endif; ?>
        <div class="hero-card-top">
          <span class="available-dot"></span>
          <span class="hero-card-available-text">Open to work · Remote / Contract</span>
        </div>
        <div class="hero-card-stats">
          <?php foreach ($impact_stats as $stat): ?>
          <div class="hero-stat-item">
            <span class="hero-stat-value"><?= e((string)$stat['value'] . $stat['suffix']) ?></span>
            <span class="hero-stat-label"><?= e($stat['label']) ?></span>
          </div>
          <?php endforeach; ?>
        </div>
        <div class="hero-card-stack">
          <p class="hero-card-stack-label">Core Stack</p>
          <p class="hero-card-stack-tags"><?= nl2br(e($hero_content['coreStack'])) ?></p>
        </div>
      </div>

    </div>

    <!-- Scroll hint -->
    <div class="hero-scroll-hint" style="position:absolute;bottom:2.5rem;left:50%;transform:translateX(-50%);display:flex;flex-direction:column;align-items:center;gap:0.5rem">
      <span style="font-family:'IBM Plex Mono',monospace;font-size:0.65rem;text-transform:uppercase;letter-spacing:0.12em;color:var(--muted)">Scroll</span>
      <i data-lucide="chevron-down" style="width:16px;height:16px;color:var(--muted)" class="bounce"></i>
    </div>
  </div>
</section>

<!-- ─── About ────────────────────────────────────────────────────────────────── -->
<section id="about" class="section" style="background:var(--surface);border-top:1px solid var(--border)">
  <div class="container">
    <div class="about-grid">

      <!-- Left: Bio -->
      <div>
        <div class="section-label" data-fade>
          <span class="section-label-num">01</span>
          <span class="section-label-text">About Me</span>
        </div>

        <h2 class="section-title" data-fade>
          Software Engineer<br>&amp; Tech Founder
        </h2>

        <div style="display:flex;flex-direction:column;gap:1.25rem;margin-top:1.75rem" data-stagger="0.12">
          <?php if (!empty($about_content['para1'])): ?>
          <p style="font-size:1.0625rem;color:var(--muted);line-height:1.8"><?= e($about_content['para1']) ?></p>
          <?php endif; ?>
          <?php if (!empty($about_content['para2'])): ?>
          <p style="font-size:1.0625rem;color:var(--muted);line-height:1.8"><?= e($about_content['para2']) ?></p>
          <?php endif; ?>
          <?php if (!empty($about_content['para3'])): ?>
          <p style="font-size:1.0625rem;color:var(--muted);line-height:1.8"><?= e($about_content['para3']) ?></p>
          <?php endif; ?>
        </div>
      </div>

      <!-- Right: Info -->
      <div data-slide-right style="display:flex;flex-direction:column;gap:2rem">

        <?php $about_img = $section_images['profile'] ?? $section_images['about'] ?? ''; ?>
        <?php if (!empty($about_img)): ?>
        <div style="display:flex;justify-content:center">
          <img src="<?= e($about_img) ?>"
               alt="Jonah Onah" style="width:160px;height:160px;border-radius:50%;object-fit:cover;border:3px solid rgba(255,255,255,0.1);box-shadow:0 0 40px rgba(99,130,255,0.2)">
        </div>
        <?php endif; ?>

        <!-- Availability badge -->
        <div style="display:inline-flex;align-items:center;gap:0.75rem;padding:0.875rem 1.25rem;background:var(--surface-2);border:1px solid var(--border);border-radius:14px">
          <span class="available-dot"></span>
          <div>
            <p style="font-family:'IBM Plex Mono',monospace;font-size:0.65rem;text-transform:uppercase;letter-spacing:0.1em;color:var(--muted);margin-bottom:0.2rem">Status</p>
            <p style="font-size:0.9rem;color:var(--green);font-weight:600">Open to opportunities</p>
          </div>
        </div>

        <!-- Contact chips -->
        <div style="display:flex;flex-direction:column;gap:0.625rem">
          <a href="mailto:<?= e($contact_info['email']) ?>" class="contact-chip">
            <i data-lucide="mail" class="contact-chip-icon" style="width:16px;height:16px"></i>
            <div>
              <p class="contact-chip-meta">Email</p>
              <p class="contact-chip-val"><?= e($contact_info['email']) ?></p>
            </div>
          </a>
          <a href="tel:<?= e(preg_replace('/\s+/','',$contact_info['phone'])) ?>" class="contact-chip">
            <i data-lucide="phone" class="contact-chip-icon" style="width:16px;height:16px"></i>
            <div>
              <p class="contact-chip-meta">Phone</p>
              <p class="contact-chip-val"><?= e($contact_info['phone']) ?></p>
            </div>
          </a>
          <div class="contact-chip" style="cursor:default">
            <i data-lucide="map-pin" class="contact-chip-icon" style="width:16px;height:16px"></i>
            <div>
              <p class="contact-chip-meta">Location</p>
              <p class="contact-chip-val"><?= e($contact_info['location']) ?></p>
            </div>
          </div>
        </div>

        <!-- Actions -->
        <div style="display:flex;gap:0.875rem;flex-wrap:wrap">
          <a href="resume.pdf" download class="btn-primary" style="font-size:0.875rem;padding:0.625rem 1.375rem">
            <i data-lucide="download" style="width:15px;height:15px"></i>
            Download CV
          </a>
          <div style="display:flex;gap:0.625rem">
            <?php foreach ($socials as $s): ?>
            <a href="<?= e($s['href']) ?>" target="_blank" rel="noopener noreferrer"
               aria-label="<?= e($s['label']) ?>" class="icon-btn">
              <i data-lucide="<?= e($s['icon']) ?>" style="width:17px;height:17px"></i>
            </a>
            <?php endforeach; ?>
          </div>
        </div>

      </div>
    </div>
  </div>
</section>

<!-- ─── Skills ───────────────────────────────────────────────────────────────── -->
<section id="skills" class="section">
  <div class="container">
    <div data-fade>
      <div class="section-label">
        <span class="section-label-num">02</span>
        <span class="section-label-text">Skills & Stack</span>
      </div>
      <h2 class="section-title">Technologies &amp; Tools</h2>
      <p class="section-sub">A versatile stack built for real-world delivery — backend, frontend, cloud, and data.</p>
    </div>

    <div class="skills-grid" data-stagger="0.15">
      <?php foreach ($skills as $sk): ?>
      <div class="skill-group">
        <div class="skill-cat-name">
          <i data-lucide="<?= e($sk['icon'] ?? 'code') ?>" style="width:13px;height:13px"></i>
          <?= e($sk['category']) ?>
        </div>
        <div class="skill-tags">
          <?php foreach ($sk['skills'] as $skill): ?>
          <span class="skill-tag"><?= e($skill) ?></span>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ─── Projects ─────────────────────────────────────────────────────────────── -->
<section id="projects" class="section" style="background:var(--surface);border-top:1px solid var(--border);border-bottom:1px solid var(--border)">
  <div class="container">
    <div style="display:flex;align-items:flex-end;justify-content:space-between;flex-wrap:wrap;gap:1.5rem" data-fade>
      <div>
        <div class="section-label">
          <span class="section-label-num">03</span>
          <span class="section-label-text">Featured Projects</span>
        </div>
        <h2 class="section-title">Selected Work</h2>
        <p class="section-sub">Systems built for scale, accessibility, and real-world impact.</p>
      </div>
    </div>

    <div class="projects-list" data-stagger="0.1">
      <?php foreach ($projects as $i => $p): ?>
      <div class="project-row" data-project-id="<?= $p['id'] ?>">
        <span class="project-num"><?= str_pad($i + 1, 2, '0', STR_PAD_LEFT) ?></span>
        <div class="project-body">
          <h3 class="project-name"><?= e($p['name']) ?></h3>
          <p class="project-tagline"><?= e($p['tagline']) ?></p>
          <div class="project-stack">
            <?php foreach ($p['stack'] as $tag): ?>
            <span class="project-stack-tag"><?= e($tag) ?></span>
            <?php endforeach; ?>
          </div>
        </div>
        <div class="project-arrow">
          <i data-lucide="arrow-up-right" style="width:20px;height:20px"></i>
        </div>
      </div>
      <?php endforeach; ?>
    </div>

    <p style="margin-top:1.75rem;font-size:0.875rem;color:var(--muted)" data-fade>
      Click any project to see details, features, and live links.
    </p>
  </div>
</section>

<!-- ─── Experience ────────────────────────────────────────────────────────────── -->
<section id="experience" class="section">
  <div class="container">
    <div data-fade>
      <div class="section-label">
        <span class="section-label-num">04</span>
        <span class="section-label-text">Experience</span>
      </div>
      <h2 class="section-title">Roles &amp; Milestones</h2>
      <p class="section-sub">A decade of shipping software, leading teams, and growing tech communities.</p>
    </div>

    <div class="experience-list" data-stagger="0.15">
      <?php foreach ($experience as $exp): ?>
      <div class="exp-card">
        <div class="exp-top">
          <h3 class="exp-title"><?= e($exp['title']) ?></h3>
          <span class="exp-period"><?= e($exp['period']) ?></span>
        </div>
        <p class="exp-company"><?= e($exp['company']) ?></p>
        <p class="exp-desc"><?= e($exp['desc']) ?></p>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ─── Services ─────────────────────────────────────────────────────────────── -->
<section id="services" class="section" style="background:var(--surface);border-top:1px solid var(--border);border-bottom:1px solid var(--border)">
  <div class="container">
    <div data-fade>
      <div class="section-label">
        <span class="section-label-num">05</span>
        <span class="section-label-text">Services</span>
      </div>
      <h2 class="section-title">How I Can Help</h2>
      <p class="section-sub">End-to-end product support — from discovery and strategy to deployment and training.</p>
    </div>

    <div class="services-grid" data-stagger="0.1">
      <?php foreach ($services as $svc): ?>
      <div class="service-card glow-card">
        <div class="service-icon-wrap">
          <i data-lucide="<?= e($svc['icon']) ?>" style="width:22px;height:22px"></i>
        </div>
        <h3 class="service-title"><?= e($svc['title']) ?></h3>
        <p class="service-desc"><?= e($svc['desc']) ?></p>
      </div>
      <?php endforeach; ?>
    </div>

    <div style="margin-top:3rem;text-align:center" data-fade>
      <button data-nav="#contact" class="btn-primary" style="font-size:0.9375rem">
        Start a Project
        <i data-lucide="arrow-right" style="width:17px;height:17px"></i>
      </button>
    </div>
  </div>
</section>

<!-- ─── Impact ───────────────────────────────────────────────────────────────── -->
<section id="impact" class="section">
  <div class="container" style="position:relative;z-index:1">
    <div style="text-align:center;margin-bottom:4rem" data-fade>
      <div class="section-label" style="justify-content:center">
        <span class="section-label-num">06</span>
        <span class="section-label-text">Impact</span>
      </div>
      <h2 class="section-title">Results That Speak</h2>
      <p class="section-sub" style="margin:1rem auto 0">Metrics from real deployments — performance, reach, and reliability.</p>
    </div>
  </div>

  <div class="impact-grid" data-stagger="0.12">
    <?php foreach ($impact_stats as $stat): ?>
    <div class="impact-stat">
      <span class="impact-num"
            data-counter="<?= e((string)$stat['value']) ?>"
            data-suffix="<?= e($stat['suffix']) ?>">
        <?= e((string)$stat['value'] . $stat['suffix']) ?>
      </span>
      <span class="impact-label"><?= e($stat['label']) ?></span>
    </div>
    <?php endforeach; ?>
  </div>
</section>

<!-- ─── Contact ──────────────────────────────────────────────────────────────── -->
<section id="contact" class="section" style="background:var(--surface);border-top:1px solid var(--border)">
  <div class="container">
    <div data-fade style="text-align:center;margin-bottom:0.5rem">
      <div class="section-label" style="justify-content:center">
        <span class="section-label-num">07</span>
        <span class="section-label-text">Contact</span>
      </div>
    </div>

    <div class="contact-grid">

      <!-- Left: Info -->
      <div data-slide-left>
        <h2 class="contact-info-title">Let's Build<br><span class="gradient-text">Something Great</span></h2>
        <p class="contact-info-sub">
          Have a project, partnership, or idea? I'm open to meaningful work.
          Let's talk about how I can help.
        </p>

        <div class="contact-items">
          <a href="mailto:<?= e($contact_info['email']) ?>" class="contact-chip">
            <i data-lucide="mail" class="contact-chip-icon" style="width:16px;height:16px"></i>
            <div>
              <p class="contact-chip-meta">Email</p>
              <p class="contact-chip-val"><?= e($contact_info['email']) ?></p>
            </div>
          </a>
          <a href="tel:<?= e(preg_replace('/\s+/','',$contact_info['phone'])) ?>" class="contact-chip">
            <i data-lucide="phone" class="contact-chip-icon" style="width:16px;height:16px"></i>
            <div>
              <p class="contact-chip-meta">Phone</p>
              <p class="contact-chip-val"><?= e($contact_info['phone']) ?></p>
            </div>
          </a>
          <div class="contact-chip" style="cursor:default">
            <i data-lucide="map-pin" class="contact-chip-icon" style="width:16px;height:16px"></i>
            <div>
              <p class="contact-chip-meta">Location</p>
              <p class="contact-chip-val"><?= e($contact_info['location']) ?></p>
            </div>
          </div>
        </div>

        <div class="contact-social">
          <?php foreach ($socials as $s): ?>
          <a href="<?= e($s['href']) ?>" target="_blank" rel="noopener noreferrer"
             aria-label="<?= e($s['label']) ?>" class="icon-btn">
            <i data-lucide="<?= e($s['icon']) ?>" style="width:17px;height:17px"></i>
          </a>
          <?php endforeach; ?>
        </div>
      </div>

      <!-- Right: Form -->
      <div data-slide-right>
        <form id="contact-form" style="background:var(--surface-2);border:1px solid var(--border);border-radius:20px;padding:2.25rem">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="contact">

          <div class="form-group">
            <label class="form-label" for="f-name">Name</label>
            <input id="f-name" type="text" name="name" required placeholder="Your full name" class="form-control">
          </div>
          <div class="form-group">
            <label class="form-label" for="f-email">Email</label>
            <input id="f-email" type="email" name="email" required placeholder="your@email.com" class="form-control">
          </div>
          <div class="form-group">
            <label class="form-label" for="f-message">Message</label>
            <textarea id="f-message" name="message" required rows="5" placeholder="Tell me about your project or idea…" class="form-control"></textarea>
          </div>

          <div class="form-actions">
            <button type="submit" data-submit-btn class="btn-primary" style="flex:1;justify-content:center">
              Send Message
              <i data-lucide="send" style="width:16px;height:16px"></i>
            </button>
            <a href="resume.pdf" download title="Download Resume" class="btn-outline" style="padding:0.75rem 1rem">
              <i data-lucide="download" style="width:17px;height:17px"></i>
            </a>
          </div>
        </form>
      </div>

    </div>
  </div>
</section>

<!-- ─── Footer ───────────────────────────────────────────────────────────────── -->
<footer>
  <div class="container">
    <div class="footer-inner">
      <p class="footer-copy">© <?= date('Y') ?> Jonah Onah. All rights reserved.</p>

      <div class="footer-links">
        <?php foreach (['about'=>'About','projects'=>'Work','experience'=>'Experience','contact'=>'Contact'] as $id=>$label): ?>
        <button data-nav="#<?= $id ?>" class="footer-link"><?= $label ?></button>
        <?php endforeach; ?>
      </div>

      <button onclick="window.scrollTo({top:0,behavior:'smooth'})"
              style="display:inline-flex;align-items:center;gap:0.375rem;font-family:'IBM Plex Mono',monospace;font-size:0.7rem;text-transform:uppercase;letter-spacing:0.1em;color:var(--muted);background:none;border:none;cursor:pointer;transition:color 0.2s"
              onmouseover="this.style.color='var(--text)'"
              onmouseout="this.style.color='var(--muted)'">
        Back to top <i data-lucide="arrow-up" style="width:13px;height:13px"></i>
      </button>
    </div>
  </div>
</footer>

<!-- ─── Project Modal ─────────────────────────────────────────────────────────── -->
<script id="projects-data" type="application/json"><?= json_encode($projects, JSON_HEX_TAG) ?></script>

<div id="project-modal" role="dialog" aria-modal="true">
  <div class="modal-content">
    <div class="modal-header">
      <div>
        <h3 id="modal-title" class="modal-title"></h3>
        <p id="modal-tagline" class="modal-tagline"></p>
      </div>
      <button id="modal-close" class="modal-close" aria-label="Close">
        <i data-lucide="x" style="width:16px;height:16px"></i>
      </button>
    </div>

    <p id="modal-desc" style="font-size:0.9375rem;color:var(--muted);line-height:1.75;margin-bottom:1.75rem"></p>

    <div style="margin-bottom:1.5rem">
      <p class="modal-section-label">My Role</p>
      <p id="modal-role" style="font-size:0.9375rem;color:var(--text)"></p>
    </div>

    <div style="margin-bottom:1.5rem">
      <p class="modal-section-label">Stack</p>
      <div id="modal-stack" style="display:flex;flex-wrap:wrap;gap:0.4rem;margin-top:0.5rem"></div>
    </div>

    <div style="margin-bottom:1.75rem">
      <p class="modal-section-label">Key Features</p>
      <ul id="modal-features" class="modal-features-list" style="margin-top:0.5rem"></ul>
    </div>

    <a id="modal-link" href="#" target="_blank" rel="noopener noreferrer" class="btn-primary" style="width:100%;justify-content:center">
      Visit Live Site
      <i data-lucide="external-link" style="width:16px;height:16px"></i>
    </a>
  </div>
</div>

<!-- ─── Toast ─────────────────────────────────────────────────────────────────── -->
<div id="toast"></div>

<!-- ─── Scripts ───────────────────────────────────────────────────────────────── -->
<script src="https://cdn.jsdelivr.net/npm/gsap@3.12.5/dist/gsap.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/gsap@3.12.5/dist/ScrollTrigger.min.js"></script>
<script src="https://unpkg.com/lucide@latest/dist/umd/lucide.min.js"></script>
<script src="assets/js/main.js"></script>
<script>lucide.createIcons();</script>
</body>
</html>
