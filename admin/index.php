<?php
session_start();
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/db.php';

// ─── Image upload helper ───────────────────────────────────────────────────────

function handle_image_upload(string $file_key, string $section): array {
    $result = ['success' => false, 'path' => '', 'error' => ''];
    if (!isset($_FILES[$file_key]) || $_FILES[$file_key]['error'] !== UPLOAD_ERR_OK) {
        $errors = [1=>'File too large (server limit)',2=>'File too large',3=>'Partial upload',4=>'No file uploaded'];
        $result['error'] = $errors[$_FILES[$file_key]['error'] ?? 4] ?? 'Upload failed.';
        return $result;
    }
    $file = $_FILES[$file_key];
    if ($file['size'] > 5 * 1024 * 1024) {
        $result['error'] = 'File too large. Maximum 5 MB.';
        return $result;
    }
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->file($file['tmp_name']);
    $ext_map = ['image/jpeg'=>'jpg','image/png'=>'png','image/gif'=>'gif','image/webp'=>'webp'];
    if (!array_key_exists($mime, $ext_map)) {
        $result['error'] = 'Invalid file type. Only JPG, PNG, GIF, WebP allowed.';
        return $result;
    }
    $upload_dir = __DIR__ . '/../uploads';
    if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);
    $filename = $section . '_' . bin2hex(random_bytes(8)) . '.' . $ext_map[$mime];
    $dest = $upload_dir . '/' . $filename;
    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        $result['error'] = 'Failed to save file. Check directory permissions.';
        return $result;
    }
    $result['success'] = true;
    $result['path'] = 'uploads/' . $filename;
    return $result;
}

// ─── Handle POST actions ───────────────────────────────────────────────────────

$login_error = '';
$save_success = '';
$save_error   = '';

// Flash messages from redirects
if (!empty($_GET['flash'])) {
    $save_success = match($_GET['flash']) {
        'img_uploaded' => 'Image uploaded successfully.',
        'img_deleted'  => 'Image removed.',
        default        => '',
    };
    if (!empty($_GET['flash_err'])) {
        $save_error = htmlspecialchars(base64_decode($_GET['flash_err']), ENT_QUOTES, 'UTF-8');
    }
}

// Login
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'login') {
    if ($_POST['password'] === ADMIN_PASSWORD) {
        $_SESSION['admin_auth'] = true;
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit;
    }
    $login_error = 'Incorrect password. Please try again.';
}

// All other POST actions require auth + CSRF
if ($_SERVER['REQUEST_METHOD'] === 'POST' && is_admin()) {
    if (!verify_csrf()) { die('Invalid CSRF token.'); }

    $action = $_POST['action'] ?? '';

    // ── Messages ──
    if ($action === 'mark_read' && isset($_POST['id'])) {
        mark_read((int)$_POST['id']);
        header('Location: ' . $_SERVER['PHP_SELF'] . '?tab=messages'); exit;
    }
    if ($action === 'delete_submission' && isset($_POST['id'])) {
        delete_submission((int)$_POST['id']);
        header('Location: ' . $_SERVER['PHP_SELF'] . '?tab=messages'); exit;
    }

    // ── Hero ──
    if ($action === 'save_hero') {
        save_content('heroContent', [
            'eyebrow'       => trim($_POST['eyebrow']       ?? ''),
            'firstName'     => trim($_POST['firstName']     ?? ''),
            'lastName'      => trim($_POST['lastName']      ?? ''),
            'availableText' => trim($_POST['availableText'] ?? ''),
            'bio'           => trim($_POST['bio']           ?? ''),
            'coreStack'     => trim($_POST['coreStack']     ?? ''),
        ]);
        $save_success = 'Hero content updated.';
    }

    // ── About ──
    if ($action === 'save_about') {
        save_content('aboutContent', [
            'para1' => trim($_POST['para1'] ?? ''),
            'para2' => trim($_POST['para2'] ?? ''),
            'para3' => trim($_POST['para3'] ?? ''),
        ]);
        $save_success = 'About content updated.';
    }

    // ── Skills ──
    if ($action === 'save_skills') {
        $skills  = [];
        $cats    = $_POST['skill_category'] ?? [];
        $icons   = $_POST['skill_icon']     ?? [];
        $tagsets = $_POST['skill_tags']     ?? [];
        foreach ($cats as $i => $cat) {
            if (trim($cat) === '') continue;
            $tags = array_values(array_filter(array_map('trim', explode(',', $tagsets[$i] ?? ''))));
            $skills[] = ['category' => trim($cat), 'icon' => trim($icons[$i] ?? 'code'), 'skills' => $tags];
        }
        save_content('skillsContent', $skills);
        $save_success = 'Skills updated.';
    }

    // ── Projects ──
    if ($action === 'save_projects') {
        $projects   = [];
        $names      = $_POST['project_name']     ?? [];
        $taglines   = $_POST['project_tagline']  ?? [];
        $roles      = $_POST['project_role']     ?? [];
        $links      = $_POST['project_link']     ?? [];
        $stacks     = $_POST['project_stack']    ?? [];
        $descs      = $_POST['project_desc']     ?? [];
        $featuresets = $_POST['project_features'] ?? [];
        foreach ($names as $i => $name) {
            if (trim($name) === '') continue;
            $stack    = array_values(array_filter(array_map('trim', explode(',', $stacks[$i] ?? ''))));
            $features = array_values(array_filter(array_map('trim', explode("\n", str_replace("\r", '', $featuresets[$i] ?? '')))));
            $projects[] = [
                'id'          => $i + 1,
                'name'        => trim($name),
                'tagline'     => trim($taglines[$i]  ?? ''),
                'role'        => trim($roles[$i]     ?? ''),
                'link'        => trim($links[$i]     ?? '#'),
                'stack'       => $stack,
                'description' => trim($descs[$i]    ?? ''),
                'features'    => $features,
            ];
        }
        save_content('projectsContent', $projects);
        $save_success = 'Projects updated.';
    }

    // ── Experience ──
    if ($action === 'save_experience') {
        $experience = [];
        $titles    = $_POST['exp_title']   ?? [];
        $companies = $_POST['exp_company'] ?? [];
        $periods   = $_POST['exp_period']  ?? [];
        $descs     = $_POST['exp_desc']    ?? [];
        foreach ($titles as $i => $title) {
            if (trim($title) === '') continue;
            $experience[] = [
                'title'   => trim($title),
                'company' => trim($companies[$i] ?? ''),
                'period'  => trim($periods[$i]   ?? ''),
                'desc'    => trim($descs[$i]     ?? ''),
            ];
        }
        save_content('experienceContent', $experience);
        $save_success = 'Experience updated.';
    }

    // ── Services ──
    if ($action === 'save_services') {
        $services = [];
        $titles = $_POST['svc_title'] ?? [];
        $icons  = $_POST['svc_icon']  ?? [];
        $descs  = $_POST['svc_desc']  ?? [];
        foreach ($titles as $i => $title) {
            if (trim($title) === '') continue;
            $services[] = [
                'icon'  => trim($icons[$i]  ?? 'code-2'),
                'title' => trim($title),
                'desc'  => trim($descs[$i]  ?? ''),
            ];
        }
        save_content('servicesContent', $services);
        $save_success = 'Services updated.';
    }

    // ── Contact Info ──
    if ($action === 'save_contact') {
        save_content('contactInfo', [
            'email'    => trim($_POST['email']    ?? ''),
            'phone'    => trim($_POST['phone']    ?? ''),
            'location' => trim($_POST['location'] ?? ''),
        ]);
        $save_success = 'Contact info updated.';
    }

    // ── Impact Stats ──
    if ($action === 'save_stats') {
        $stats    = [];
        $values   = $_POST['stat_value']  ?? [];
        $suffixes = $_POST['stat_suffix'] ?? [];
        $labels   = $_POST['stat_label']  ?? [];
        foreach ($values as $i => $val) {
            if (trim($labels[$i] ?? '') === '') continue;
            $stats[] = ['value' => (float)$val, 'suffix' => $suffixes[$i] ?? '', 'label' => trim($labels[$i])];
        }
        save_content('impactStats', $stats);
        $save_success = 'Impact stats updated.';
    }

    // ── Image Upload ──
    if ($action === 'upload_image') {
        $allowed = ['hero','about','projects','experience','services','profile'];
        $section = $_POST['section'] ?? '';
        if (!in_array($section, $allowed, true)) {
            header('Location: ' . $_SERVER['PHP_SELF'] . '?tab=images&flash_err=' . base64_encode('Invalid section.')); exit;
        }
        $upload = handle_image_upload('image', $section);
        if ($upload['success']) {
            $imgs = get_content()['sectionImages'] ?? [];
            // Remove old file
            if (!empty($imgs[$section])) {
                $old = __DIR__ . '/../' . $imgs[$section];
                if (file_exists($old)) @unlink($old);
            }
            $imgs[$section] = $upload['path'];
            save_content('sectionImages', $imgs);
            header('Location: ' . $_SERVER['PHP_SELF'] . '?tab=images&flash=img_uploaded'); exit;
        } else {
            header('Location: ' . $_SERVER['PHP_SELF'] . '?tab=images&flash_err=' . base64_encode($upload['error'])); exit;
        }
    }

    // ── Image Delete ──
    if ($action === 'delete_image') {
        $section = $_POST['section'] ?? '';
        $imgs = get_content()['sectionImages'] ?? [];
        if (!empty($imgs[$section])) {
            $old = __DIR__ . '/../' . $imgs[$section];
            if (file_exists($old)) @unlink($old);
            $imgs[$section] = '';
            save_content('sectionImages', $imgs);
        }
        header('Location: ' . $_SERVER['PHP_SELF'] . '?tab=images&flash=img_deleted'); exit;
    }
}

// ─── Load data ─────────────────────────────────────────────────────────────────

$is_auth    = is_admin();
$active_tab = $_GET['tab'] ?? 'overview';
$view_msg_id = isset($_GET['id']) ? (int)$_GET['id'] : null;

if ($is_auth) {
    $submissions  = get_submissions();
    $unread_count = count(array_filter($submissions, fn($s) => !$s['read']));
    $content      = get_content();

    $contact_info       = $content['contactInfo']       ?? ['email'=>'','phone'=>'','location'=>''];
    $impact_stats       = $content['impactStats']       ?? [];
    $hero_content       = $content['heroContent']       ?? ['eyebrow'=>'','firstName'=>'JONAH','lastName'=>'ONAH','availableText'=>'Available for New Projects','bio'=>'','coreStack'=>''];
    $about_content      = $content['aboutContent']      ?? ['para1'=>'','para2'=>'','para3'=>''];
    $skills_content     = $content['skillsContent']     ?? [];
    $projects_content   = $content['projectsContent']   ?? [];
    $experience_content = $content['experienceContent'] ?? [];
    $services_content   = $content['servicesContent']   ?? [];
    $section_images     = $content['sectionImages']     ?? [];

    $view_msg = null;
    if ($view_msg_id) {
        foreach ($submissions as $s) {
            if ($s['id'] === $view_msg_id) { $view_msg = $s; break; }
        }
        if ($view_msg && !$view_msg['read']) {
            mark_read($view_msg_id);
            $view_msg['read'] = 1;
            foreach ($submissions as &$s) {
                if ($s['id'] === $view_msg_id) { $s['read'] = 1; break; }
            }
            unset($s);
            $unread_count = max(0, $unread_count - 1);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin — <?= SITE_NAME ?></title>
  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    tailwind.config = {
      theme: {
        extend: {
          colors: {
            bg:      'hsl(222 47% 4%)',
            card:    'hsl(215 45% 11%)',
            primary: 'hsl(220 100% 59%)',
            muted:   'hsl(220 20% 70%)',
            border:  'rgba(255,255,255,0.08)',
          },
          fontFamily: {
            sans: ['Inter', 'sans-serif'],
            mono: ['"IBM Plex Mono"', 'monospace'],
          },
        },
      },
    };
  </script>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600&family=IBM+Plex+Mono:wght@400;500&family=Sora:wght@600;700&display=swap" rel="stylesheet">
  <style>
    body { background: hsl(222 47% 4%); color: hsl(230 60% 97%); font-family: 'Inter', sans-serif; }
    .tab-btn { transition: background 0.2s, color 0.2s; }
    .tab-btn.active { background: hsl(220 100% 59%); color: #fff; }
    .tab-btn:not(.active):hover { background: rgba(255,255,255,0.05); }
    .sub-tab { transition: background 0.15s, color 0.15s; cursor: pointer; padding: 0.35rem 0.875rem; border-radius: 999px; font-size: 0.78rem; font-weight: 500; border: 1px solid transparent; }
    .sub-tab.active { background: rgba(255,255,255,0.1); border-color: rgba(255,255,255,0.15); color: #fff; }
    .sub-tab:not(.active) { color: hsl(220 20% 60%); }
    .sub-tab:not(.active):hover { color: #fff; }
    .msg-row:hover { background: rgba(255,255,255,0.04); }
    .msg-row.unread td:first-child { border-left: 3px solid hsl(220 100% 59%); }
    input, textarea, select {
      background: hsl(222 47% 7%);
      border: 1px solid rgba(255,255,255,0.1);
      color: hsl(230 60% 97%);
      border-radius: 10px;
      padding: 0.625rem 0.875rem;
      width: 100%;
      font-size: 0.875rem;
      transition: border-color 0.2s;
    }
    input:focus, textarea:focus, select:focus { outline: none; border-color: hsl(220 100% 59%); }
    label { font-size: 0.75rem; color: hsl(220 20% 70%); text-transform: uppercase; letter-spacing: 0.1em; margin-bottom: 0.375rem; display: block; }
    .btn-primary {
      display: inline-flex; align-items: center; gap: 0.5rem;
      padding: 0.6rem 1.25rem; border-radius: 9999px;
      background: hsl(220 100% 59%); color: #fff;
      font-size: 0.875rem; font-weight: 500; cursor: pointer;
      border: none; transition: background 0.2s, transform 0.2s;
    }
    .btn-primary:hover { background: hsl(220 100% 52%); transform: scale(1.03); }
    .btn-secondary {
      display: inline-flex; align-items: center; gap: 0.5rem;
      padding: 0.55rem 1.1rem; border-radius: 9999px;
      background: transparent; color: hsl(230 60% 90%);
      border: 1px solid rgba(255,255,255,0.15);
      font-size: 0.8rem; cursor: pointer; transition: background 0.2s;
    }
    .btn-secondary:hover { background: rgba(255,255,255,0.06); }
    .btn-danger {
      display: inline-flex; align-items: center; gap: 0.5rem;
      padding: 0.5rem 1rem; border-radius: 9999px;
      background: transparent; color: hsl(0 80% 65%);
      border: 1px solid hsl(0 80% 65% / 0.4);
      font-size: 0.8rem; cursor: pointer; transition: background 0.2s;
    }
    .btn-danger:hover { background: hsl(0 80% 65% / 0.1); }
    .card { background: hsl(215 45% 11%); border: 1px solid rgba(255,255,255,0.08); border-radius: 20px; }
    .section-divider { border: none; border-top: 1px solid rgba(255,255,255,0.07); margin: 2rem 0; }
    .item-card { background: hsl(222 47% 7%); border: 1px solid rgba(255,255,255,0.07); border-radius: 14px; padding: 1.25rem; }
    textarea { resize: vertical; min-height: 80px; }
    .img-preview { width: 100%; height: 140px; object-fit: cover; border-radius: 10px; border: 1px solid rgba(255,255,255,0.08); }
    .img-placeholder { width: 100%; height: 140px; border-radius: 10px; border: 2px dashed rgba(255,255,255,0.1); display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 0.5rem; color: hsl(220 20% 45%); font-size: 0.75rem; }
  </style>
</head>
<body class="min-h-screen">

<?php if (!$is_auth): ?>
<!-- ─── Login ──────────────────────────────────────────────────────────────── -->
<div class="min-h-screen flex items-center justify-center p-4">
  <div class="card p-8 w-full max-w-sm">
    <div class="text-center mb-8">
      <p class="text-xs font-mono uppercase tracking-widest mb-2" style="color:hsl(220 100% 59%)">OnahJonah</p>
      <h1 class="text-2xl font-semibold" style="font-family:'Sora',sans-serif">Admin Dashboard</h1>
      <p class="text-sm mt-1" style="color:hsl(220 20% 70%)">Enter your password to continue</p>
    </div>
    <?php if ($login_error): ?>
      <div class="mb-4 text-sm text-center" style="color:hsl(0 80% 65%)"><?= e($login_error) ?></div>
    <?php endif; ?>
    <form method="POST">
      <input type="hidden" name="action" value="login">
      <div class="mb-5">
        <label for="password">Password</label>
        <input type="password" id="password" name="password" autofocus required>
      </div>
      <button type="submit" class="btn-primary w-full justify-center">Sign In</button>
    </form>
    <p class="text-center text-xs mt-6" style="color:hsl(220 20% 50%)">
      <a href="../" class="hover:underline">← Back to site</a>
    </p>
  </div>
</div>

<?php else: ?>
<!-- ─── Dashboard ─────────────────────────────────────────────────────────── -->

<header style="border-bottom:1px solid rgba(255,255,255,0.06); background:hsl(215 45% 8%)">
  <div class="max-w-6xl mx-auto px-6 py-4 flex items-center justify-between">
    <div class="flex items-center gap-3">
      <span class="text-xs font-mono uppercase tracking-widest" style="color:hsl(220 100% 59%)">OnahJonah</span>
      <span style="color:rgba(255,255,255,0.15)">/</span>
      <span class="text-sm font-medium">Admin</span>
    </div>
    <div class="flex items-center gap-4">
      <a href="../" target="_blank" class="text-xs flex items-center gap-1.5" style="color:hsl(220 20% 70%)" onmouseover="this.style.color='#fff'" onmouseout="this.style.color='hsl(220 20% 70%)'">
        <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
        View site
      </a>
      <a href="logout.php" class="text-xs" style="color:hsl(0 80% 65%)" onmouseover="this.style.color='hsl(0 80% 75%)'" onmouseout="this.style.color='hsl(0 80% 65%)'">Sign out</a>
    </div>
  </div>
</header>

<div class="max-w-6xl mx-auto px-6 py-8">

  <!-- Alerts -->
  <?php if ($save_success): ?>
    <div class="mb-6 text-sm px-4 py-3 rounded-xl flex items-center gap-2" style="background:hsl(142 70% 15%);border:1px solid hsl(142 70% 30%);color:hsl(142 80% 70%)">
      <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg>
      <?= e($save_success) ?>
    </div>
  <?php endif; ?>
  <?php if ($save_error): ?>
    <div class="mb-6 text-sm px-4 py-3 rounded-xl flex items-center gap-2" style="background:hsl(0 70% 15%);border:1px solid hsl(0 70% 35%);color:hsl(0 80% 70%)">
      <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
      <?= e($save_error) ?>
    </div>
  <?php endif; ?>

  <!-- Main Tabs -->
  <nav class="flex gap-1 mb-8 p-1 rounded-2xl w-fit" style="background:hsl(215 45% 8%)">
    <?php
    $tabs = [
      'overview' => 'Overview',
      'messages' => 'Messages' . ($unread_count > 0 ? " ({$unread_count})" : ''),
      'content'  => 'Content',
      'images'   => 'Images',
    ];
    foreach ($tabs as $key => $label):
      $active = $active_tab === $key ? 'active' : '';
    ?>
      <a href="?tab=<?= $key ?>" class="tab-btn <?= $active ?> px-5 py-2 rounded-xl text-sm font-medium"
         style="<?= !$active ? 'color:hsl(220 20% 70%)' : '' ?>"><?= e($label) ?></a>
    <?php endforeach; ?>
  </nav>

  <!-- ═══ OVERVIEW ══════════════════════════════════════════════════════════ -->
  <?php if ($active_tab === 'overview'): ?>

  <h2 class="text-xl font-semibold mb-6" style="font-family:'Sora',sans-serif">Dashboard Overview</h2>

  <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-8">
    <?php
    $total   = count($submissions);
    $unread  = $unread_count;
    $read_ct = $total - $unread;
    foreach ([['Total Messages',$total,'hsl(220 100% 59%)'],['Unread',$unread,'hsl(38 92% 60%)'],['Read',$read_ct,'hsl(142 70% 55%)']] as [$lbl,$val,$clr]): ?>
      <div class="card p-6">
        <p class="text-xs uppercase tracking-widest mb-2 font-mono" style="color:hsl(220 20% 70%)"><?= $lbl ?></p>
        <p class="text-3xl font-bold" style="color:<?= $clr ?>;font-family:'Sora',sans-serif"><?= $val ?></p>
      </div>
    <?php endforeach; ?>
  </div>

  <div class="card overflow-hidden">
    <div class="px-6 py-4 flex items-center justify-between" style="border-bottom:1px solid rgba(255,255,255,0.06)">
      <h3 class="text-sm font-semibold">Recent Messages</h3>
      <a href="?tab=messages" class="text-xs" style="color:hsl(220 100% 59%)">View all →</a>
    </div>
    <?php $recent = array_slice($submissions, 0, 5); ?>
    <?php if (empty($recent)): ?>
      <p class="px-6 py-8 text-sm text-center" style="color:hsl(220 20% 50%)">No messages yet.</p>
    <?php else: ?>
      <table class="w-full text-sm">
        <tbody>
          <?php foreach ($recent as $s): ?>
          <tr class="msg-row <?= !$s['read'] ? 'unread' : '' ?>" style="border-bottom:1px solid rgba(255,255,255,0.04)">
            <td class="pl-6 pr-3 py-3.5">
              <div class="font-medium"><?= e($s['name']) ?></div>
              <div class="text-xs mt-0.5" style="color:hsl(220 20% 60%)"><?= e($s['email']) ?></div>
            </td>
            <td class="px-3 py-3.5 max-w-xs">
              <p class="truncate text-xs" style="color:hsl(220 20% 70%)"><?= e(mb_substr($s['message'],0,80)) ?><?= mb_strlen($s['message'])>80?'…':'' ?></p>
            </td>
            <td class="px-3 py-3.5 text-xs whitespace-nowrap" style="color:hsl(220 20% 50%)"><?= e(substr($s['created_at'],0,16)) ?></td>
            <td class="pl-3 pr-6 py-3.5 text-right">
              <a href="?tab=messages&id=<?= $s['id'] ?>" class="text-xs px-3 py-1 rounded-full" style="color:hsl(220 100% 59%);border:1px solid hsl(220 100% 59% / 0.3)">View</a>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>

  <div class="mt-8 grid grid-cols-1 sm:grid-cols-3 gap-4">
    <a href="?tab=content" class="card p-5 flex items-center gap-4 hover:border-white/20 transition-colors" style="text-decoration:none">
      <div class="w-10 h-10 rounded-xl flex items-center justify-center flex-shrink-0" style="background:hsl(220 100% 59% / 0.15)">
        <svg width="18" height="18" fill="none" stroke="hsl(220 100% 59%)" stroke-width="2" viewBox="0 0 24 24"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
      </div>
      <div><p class="text-sm font-medium">Edit Content</p><p class="text-xs mt-0.5" style="color:hsl(220 20% 60%)">Text, projects, experience & more</p></div>
    </a>
    <a href="?tab=images" class="card p-5 flex items-center gap-4 hover:border-white/20 transition-colors" style="text-decoration:none">
      <div class="w-10 h-10 rounded-xl flex items-center justify-center flex-shrink-0" style="background:hsl(270 80% 60% / 0.15)">
        <svg width="18" height="18" fill="none" stroke="hsl(270 80% 70%)" stroke-width="2" viewBox="0 0 24 24"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
      </div>
      <div><p class="text-sm font-medium">Manage Images</p><p class="text-xs mt-0.5" style="color:hsl(220 20% 60%)">Upload section & profile photos</p></div>
    </a>
    <a href="../" target="_blank" class="card p-5 flex items-center gap-4 hover:border-white/20 transition-colors" style="text-decoration:none">
      <div class="w-10 h-10 rounded-xl flex items-center justify-center flex-shrink-0" style="background:hsl(142 70% 55% / 0.12)">
        <svg width="18" height="18" fill="none" stroke="hsl(142 70% 55%)" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>
      </div>
      <div><p class="text-sm font-medium">View Portfolio</p><p class="text-xs mt-0.5" style="color:hsl(220 20% 60%)">Opens live site in a new tab</p></div>
    </a>
  </div>

  <!-- ═══ MESSAGES ══════════════════════════════════════════════════════════ -->
  <?php elseif ($active_tab === 'messages'): ?>

  <?php if ($view_msg): ?>
    <div class="mb-6">
      <a href="?tab=messages" class="text-sm flex items-center gap-1.5" style="color:hsl(220 20% 70%)" onmouseover="this.style.color='#fff'" onmouseout="this.style.color='hsl(220 20% 70%)'">
        <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><polyline points="15 18 9 12 15 6"/></svg>
        All messages
      </a>
    </div>
    <div class="card p-7 max-w-2xl">
      <div class="flex items-start justify-between gap-4 mb-6">
        <div>
          <h2 class="text-lg font-semibold" style="font-family:'Sora',sans-serif"><?= e($view_msg['name']) ?></h2>
          <p class="text-sm mt-0.5" style="color:hsl(220 100% 59%)"><?= e($view_msg['email']) ?></p>
          <p class="text-xs mt-1" style="color:hsl(220 20% 50%)"><?= e($view_msg['created_at']) ?></p>
        </div>
        <span class="text-xs px-3 py-1 rounded-full flex-shrink-0" style="background:hsl(142 70% 55% / 0.15);color:hsl(142 70% 65%)">Read</span>
      </div>
      <div class="text-sm leading-relaxed p-4 rounded-xl" style="background:hsl(222 47% 7%);color:hsl(220 20% 85%);white-space:pre-wrap"><?= e($view_msg['message']) ?></div>
      <div class="mt-6 flex gap-3">
        <a href="mailto:<?= e($view_msg['email']) ?>?subject=Re: Your message on OnahJonah.xyz" class="btn-primary" style="text-decoration:none">
          <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><polyline points="9 11 12 14 22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
          Reply via email
        </a>
        <form method="POST" onsubmit="return confirm('Delete this message?')">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="delete_submission">
          <input type="hidden" name="id" value="<?= (int)$view_msg['id'] ?>">
          <button type="submit" class="btn-danger">
            <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/></svg>
            Delete
          </button>
        </form>
      </div>
    </div>

  <?php else: ?>
    <div class="flex items-center justify-between mb-6">
      <h2 class="text-xl font-semibold" style="font-family:'Sora',sans-serif">
        Messages
        <?php if ($unread_count > 0): ?>
          <span class="ml-2 text-xs px-2.5 py-0.5 rounded-full font-mono" style="background:hsl(220 100% 59%);color:#fff"><?= $unread_count ?> unread</span>
        <?php endif; ?>
      </h2>
    </div>
    <?php if (empty($submissions)): ?>
      <div class="card p-12 text-center">
        <p class="text-sm" style="color:hsl(220 20% 50%)">No messages yet.</p>
      </div>
    <?php else: ?>
      <div class="card overflow-hidden">
        <table class="w-full text-sm">
          <thead>
            <tr style="border-bottom:1px solid rgba(255,255,255,0.06)">
              <th class="text-left px-6 py-3 text-xs font-medium uppercase tracking-wider" style="color:hsl(220 20% 50%)">From</th>
              <th class="text-left px-3 py-3 text-xs font-medium uppercase tracking-wider" style="color:hsl(220 20% 50%)">Preview</th>
              <th class="text-left px-3 py-3 text-xs font-medium uppercase tracking-wider" style="color:hsl(220 20% 50%)">Date</th>
              <th class="px-6 py-3"></th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($submissions as $s): ?>
            <tr class="msg-row <?= !$s['read'] ? 'unread' : '' ?>" style="border-bottom:1px solid rgba(255,255,255,0.04)">
              <td class="pl-6 pr-3 py-3.5 min-w-[160px]">
                <div class="font-medium <?= !$s['read'] ? 'text-white' : '' ?>"><?= e($s['name']) ?></div>
                <div class="text-xs mt-0.5 truncate max-w-[160px]" style="color:hsl(220 20% 60%)"><?= e($s['email']) ?></div>
              </td>
              <td class="px-3 py-3.5">
                <p class="truncate text-xs max-w-xs" style="color:hsl(220 20% 60%)"><?= e(mb_substr($s['message'],0,90)) ?><?= mb_strlen($s['message'])>90?'…':'' ?></p>
              </td>
              <td class="px-3 py-3.5 text-xs whitespace-nowrap" style="color:hsl(220 20% 50%)"><?= e(substr($s['created_at'],0,16)) ?></td>
              <td class="pl-3 pr-6 py-3.5">
                <div class="flex items-center gap-2 justify-end">
                  <a href="?tab=messages&id=<?= $s['id'] ?>" class="text-xs px-3 py-1.5 rounded-full" style="color:hsl(220 100% 59%);border:1px solid hsl(220 100% 59% / 0.3);white-space:nowrap">View</a>
                  <?php if (!$s['read']): ?>
                  <form method="POST" class="inline">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="mark_read">
                    <input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
                    <button type="submit" class="text-xs px-3 py-1.5 rounded-full" style="color:hsl(142 70% 55%);border:1px solid hsl(142 70% 55% / 0.3);cursor:pointer;background:transparent">Mark read</button>
                  </form>
                  <?php endif; ?>
                  <form method="POST" class="inline" onsubmit="return confirm('Delete this message?')">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete_submission">
                    <input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
                    <button type="submit" style="background:transparent;border:none;cursor:pointer;color:hsl(0 80% 65%);padding:0.375rem" title="Delete">
                      <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/></svg>
                    </button>
                  </form>
                </div>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  <?php endif; ?>

  <!-- ═══ CONTENT ══════════════════════════════════════════════════════════ -->
  <?php elseif ($active_tab === 'content'): ?>

  <div class="flex items-center justify-between mb-6">
    <h2 class="text-xl font-semibold" style="font-family:'Sora',sans-serif">Edit Content</h2>
  </div>

  <!-- Content sub-tabs -->
  <div class="flex flex-wrap gap-1.5 mb-8 p-1.5 rounded-2xl" style="background:hsl(215 45% 8%)">
    <?php foreach (['hero'=>'Hero','about'=>'About','skills'=>'Skills','projects'=>'Projects','experience'=>'Experience','services'=>'Services','contact'=>'Contact & Stats'] as $k=>$v): ?>
      <button type="button" class="sub-tab <?= ($k==='hero'?'active':'') ?>" data-sub="<?= $k ?>"><?= $v ?></button>
    <?php endforeach; ?>
  </div>

  <!-- ── Hero ─────────────────────────────────────────────────────────────── -->
  <div data-sub-panel="hero">
    <div class="card p-7">
      <h3 class="text-base font-semibold mb-1">Hero Section</h3>
      <p class="text-xs mb-6" style="color:hsl(220 20% 55%)">The top banner of the portfolio page.</p>
      <form method="POST">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save_hero">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div>
            <label>First Name</label>
            <input type="text" name="firstName" value="<?= e($hero_content['firstName'] ?? 'JONAH') ?>">
          </div>
          <div>
            <label>Last Name</label>
            <input type="text" name="lastName" value="<?= e($hero_content['lastName'] ?? 'ONAH') ?>">
          </div>
          <div class="sm:col-span-2">
            <label>Eyebrow Text</label>
            <input type="text" name="eyebrow" value="<?= e($hero_content['eyebrow'] ?? '') ?>" placeholder="Software Engineer · Tech Founder · Nigeria">
          </div>
          <div class="sm:col-span-2">
            <label>Availability Badge Text</label>
            <input type="text" name="availableText" value="<?= e($hero_content['availableText'] ?? 'Available for New Projects') ?>">
          </div>
          <div class="sm:col-span-2">
            <label>Hero Bio</label>
            <textarea name="bio" rows="3"><?= e($hero_content['bio'] ?? '') ?></textarea>
          </div>
          <div class="sm:col-span-2">
            <label>Core Stack Display (shown in hero card)</label>
            <textarea name="coreStack" rows="2" placeholder="Python · Django · React · PostgreSQL&#10;AWS · Docker · Node.js · Flutter"><?= e($hero_content['coreStack'] ?? '') ?></textarea>
          </div>
        </div>
        <button type="submit" class="btn-primary mt-6">Save Hero Content</button>
      </form>
    </div>
  </div>

  <!-- ── About ─────────────────────────────────────────────────────────────── -->
  <div data-sub-panel="about" style="display:none">
    <div class="card p-7">
      <h3 class="text-base font-semibold mb-1">About Section</h3>
      <p class="text-xs mb-6" style="color:hsl(220 20% 55%)">The bio paragraphs in the About Me section.</p>
      <form method="POST">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save_about">
        <div class="space-y-4">
          <div>
            <label>Paragraph 1</label>
            <textarea name="para1" rows="3"><?= e($about_content['para1'] ?? '') ?></textarea>
          </div>
          <div>
            <label>Paragraph 2</label>
            <textarea name="para2" rows="3"><?= e($about_content['para2'] ?? '') ?></textarea>
          </div>
          <div>
            <label>Paragraph 3</label>
            <textarea name="para3" rows="3"><?= e($about_content['para3'] ?? '') ?></textarea>
          </div>
        </div>
        <button type="submit" class="btn-primary mt-6">Save About Content</button>
      </form>
    </div>
  </div>

  <!-- ── Skills ─────────────────────────────────────────────────────────────── -->
  <div data-sub-panel="skills" style="display:none">
    <div class="card p-7">
      <h3 class="text-base font-semibold mb-1">Skills & Stack</h3>
      <p class="text-xs mb-6" style="color:hsl(220 20% 55%)">Skill categories and their tags. Separate tags with commas.</p>
      <form method="POST">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save_skills">
        <div id="skills-list" class="space-y-3">
          <?php foreach ($skills_content as $sk): ?>
          <div class="skill-row item-card">
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mb-3">
              <div>
                <label>Category Name</label>
                <input type="text" name="skill_category[]" value="<?= e($sk['category']) ?>" placeholder="Backend" required>
              </div>
              <div>
                <label>Icon (Lucide name)</label>
                <input type="text" name="skill_icon[]" value="<?= e($sk['icon']) ?>" placeholder="server">
              </div>
              <div class="flex items-end">
                <button type="button" onclick="removeRow(this, '.skill-row')" class="btn-danger w-full justify-center">Remove</button>
              </div>
            </div>
            <div>
              <label>Skills (comma-separated)</label>
              <input type="text" name="skill_tags[]" value="<?= e(implode(', ', $sk['skills'])) ?>" placeholder="Python, Django, FastAPI">
            </div>
          </div>
          <?php endforeach; ?>
        </div>
        <button type="button" onclick="addSkillRow()" class="mt-3 text-xs flex items-center gap-1.5" style="color:hsl(220 100% 59%);background:transparent;border:none;cursor:pointer">
          <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
          Add category
        </button>
        <button type="submit" class="btn-primary mt-5">Save Skills</button>
      </form>
    </div>
  </div>

  <!-- ── Projects ───────────────────────────────────────────────────────────── -->
  <div data-sub-panel="projects" style="display:none">
    <div class="card p-7">
      <h3 class="text-base font-semibold mb-1">Projects</h3>
      <p class="text-xs mb-6" style="color:hsl(220 20% 55%)">Featured projects shown on the portfolio. Stack: comma-separated. Features: one per line.</p>
      <form method="POST">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save_projects">
        <div id="projects-list" class="space-y-4">
          <?php foreach ($projects_content as $p): ?>
          <div class="project-row item-card">
            <div class="flex justify-between items-center mb-3">
              <span class="text-xs font-mono uppercase tracking-wider" style="color:hsl(220 20% 50%)">Project</span>
              <button type="button" onclick="removeRow(this, '.project-row')" class="btn-danger" style="padding:0.3rem 0.7rem;font-size:0.72rem">Remove</button>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mb-3">
              <div>
                <label>Project Name</label>
                <input type="text" name="project_name[]" value="<?= e($p['name']) ?>" required>
              </div>
              <div>
                <label>Tagline</label>
                <input type="text" name="project_tagline[]" value="<?= e($p['tagline']) ?>">
              </div>
              <div>
                <label>Your Role</label>
                <input type="text" name="project_role[]" value="<?= e($p['role']) ?>">
              </div>
              <div>
                <label>Live URL</label>
                <input type="url" name="project_link[]" value="<?= e($p['link']) ?>" placeholder="https://...">
              </div>
              <div class="sm:col-span-2">
                <label>Stack (comma-separated)</label>
                <input type="text" name="project_stack[]" value="<?= e(implode(', ', $p['stack'])) ?>" placeholder="Django, React, PostgreSQL">
              </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
              <div>
                <label>Description</label>
                <textarea name="project_desc[]" rows="4"><?= e($p['description']) ?></textarea>
              </div>
              <div>
                <label>Key Features (one per line)</label>
                <textarea name="project_features[]" rows="4"><?= e(implode("\n", $p['features'])) ?></textarea>
              </div>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
        <button type="button" onclick="addProjectRow()" class="mt-3 text-xs flex items-center gap-1.5" style="color:hsl(220 100% 59%);background:transparent;border:none;cursor:pointer">
          <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
          Add project
        </button>
        <button type="submit" class="btn-primary mt-5">Save Projects</button>
      </form>
    </div>
  </div>

  <!-- ── Experience ─────────────────────────────────────────────────────────── -->
  <div data-sub-panel="experience" style="display:none">
    <div class="card p-7">
      <h3 class="text-base font-semibold mb-1">Experience</h3>
      <p class="text-xs mb-6" style="color:hsl(220 20% 55%)">Career roles and milestones shown on the portfolio.</p>
      <form method="POST">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save_experience">
        <div id="experience-list" class="space-y-4">
          <?php foreach ($experience_content as $exp): ?>
          <div class="exp-row item-card">
            <div class="flex justify-between items-center mb-3">
              <span class="text-xs font-mono uppercase tracking-wider" style="color:hsl(220 20% 50%)">Role</span>
              <button type="button" onclick="removeRow(this, '.exp-row')" class="btn-danger" style="padding:0.3rem 0.7rem;font-size:0.72rem">Remove</button>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mb-3">
              <div class="sm:col-span-2">
                <label>Job Title</label>
                <input type="text" name="exp_title[]" value="<?= e($exp['title']) ?>" required>
              </div>
              <div>
                <label>Period</label>
                <input type="text" name="exp_period[]" value="<?= e($exp['period']) ?>" placeholder="2022 – Present">
              </div>
              <div class="sm:col-span-3">
                <label>Company / Organisation</label>
                <input type="text" name="exp_company[]" value="<?= e($exp['company']) ?>">
              </div>
            </div>
            <div>
              <label>Description</label>
              <textarea name="exp_desc[]" rows="3"><?= e($exp['desc']) ?></textarea>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
        <button type="button" onclick="addExpRow()" class="mt-3 text-xs flex items-center gap-1.5" style="color:hsl(220 100% 59%);background:transparent;border:none;cursor:pointer">
          <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
          Add role
        </button>
        <button type="submit" class="btn-primary mt-5">Save Experience</button>
      </form>
    </div>
  </div>

  <!-- ── Services ───────────────────────────────────────────────────────────── -->
  <div data-sub-panel="services" style="display:none">
    <div class="card p-7">
      <h3 class="text-base font-semibold mb-1">Services</h3>
      <p class="text-xs mb-6" style="color:hsl(220 20% 55%)">The service cards shown on the portfolio. Icon is a <a href="https://lucide.dev/icons/" target="_blank" style="color:hsl(220 100% 59%)">Lucide icon</a> name.</p>
      <form method="POST">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save_services">
        <div id="services-list" class="space-y-3">
          <?php foreach ($services_content as $svc): ?>
          <div class="svc-row item-card">
            <div class="flex justify-between items-center mb-3">
              <span class="text-xs font-mono uppercase tracking-wider" style="color:hsl(220 20% 50%)">Service</span>
              <button type="button" onclick="removeRow(this, '.svc-row')" class="btn-danger" style="padding:0.3rem 0.7rem;font-size:0.72rem">Remove</button>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mb-3">
              <div>
                <label>Icon Name</label>
                <input type="text" name="svc_icon[]" value="<?= e($svc['icon']) ?>" placeholder="code-2">
              </div>
              <div class="sm:col-span-2">
                <label>Service Title</label>
                <input type="text" name="svc_title[]" value="<?= e($svc['title']) ?>" required>
              </div>
            </div>
            <div>
              <label>Description</label>
              <textarea name="svc_desc[]" rows="2"><?= e($svc['desc']) ?></textarea>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
        <button type="button" onclick="addSvcRow()" class="mt-3 text-xs flex items-center gap-1.5" style="color:hsl(220 100% 59%);background:transparent;border:none;cursor:pointer">
          <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
          Add service
        </button>
        <button type="submit" class="btn-primary mt-5">Save Services</button>
      </form>
    </div>
  </div>

  <!-- ── Contact & Stats ────────────────────────────────────────────────────── -->
  <div data-sub-panel="contact" style="display:none">
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

      <div class="card p-7">
        <h3 class="text-base font-semibold mb-1">Contact Information</h3>
        <p class="text-xs mb-6" style="color:hsl(220 20% 55%)">Shown in the Contact and About sections.</p>
        <form method="POST">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="save_contact">
          <div class="space-y-4">
            <div><label>Email</label><input type="email" name="email" value="<?= e($contact_info['email'] ?? '') ?>" required></div>
            <div><label>Phone</label><input type="text" name="phone" value="<?= e($contact_info['phone'] ?? '') ?>"></div>
            <div><label>Location</label><input type="text" name="location" value="<?= e($contact_info['location'] ?? '') ?>"></div>
          </div>
          <button type="submit" class="btn-primary mt-6">Save Contact Info</button>
        </form>
      </div>

      <div class="card p-7">
        <h3 class="text-base font-semibold mb-1">Impact Statistics</h3>
        <p class="text-xs mb-6" style="color:hsl(220 20% 55%)">Animated counters in the Impact section.</p>
        <form method="POST">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="save_stats">
          <div id="stats-list" class="space-y-3">
            <?php foreach ($impact_stats as $stat): ?>
            <div class="stat-row flex gap-2 items-center">
              <input type="number" name="stat_value[]" value="<?= e($stat['value']) ?>" placeholder="Value" step="0.1" style="width:90px;flex-shrink:0" required>
              <input type="text" name="stat_suffix[]" value="<?= e($stat['suffix']) ?>" placeholder="Suffix" style="width:64px;flex-shrink:0">
              <input type="text" name="stat_label[]" value="<?= e($stat['label']) ?>" placeholder="Label" style="flex:1" required>
              <button type="button" onclick="this.closest('.stat-row').remove()" style="background:transparent;border:none;cursor:pointer;color:hsl(0 80% 65%);flex-shrink:0;padding:4px">
                <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
              </button>
            </div>
            <?php endforeach; ?>
          </div>
          <button type="button" onclick="addStat()" class="mt-3 text-xs flex items-center gap-1.5" style="color:hsl(220 100% 59%);background:transparent;border:none;cursor:pointer;padding:0">
            <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
            Add stat
          </button>
          <button type="submit" class="btn-primary mt-5">Save Stats</button>
        </form>
      </div>

    </div>
  </div>

  <!-- ═══ IMAGES ════════════════════════════════════════════════════════════ -->
  <?php elseif ($active_tab === 'images'): ?>

  <h2 class="text-xl font-semibold mb-2" style="font-family:'Sora',sans-serif">Section Images</h2>
  <p class="text-sm mb-8" style="color:hsl(220 20% 60%)">Upload images for each section. Accepted formats: JPG, PNG, GIF, WebP. Max 5 MB each.</p>

  <?php
  $image_sections = [
    'profile'    => ['Profile / About Photo',   'Circular photo shown in the About section.'],
    'hero'       => ['Hero Background',          'Background image behind the hero section.'],
    'about'      => ['About Section Image',      'Decorative image displayed in the About section.'],
    'projects'   => ['Projects Section Image',   'Image shown in the Projects section header.'],
    'experience' => ['Experience Section Image', 'Image shown in the Experience section.'],
    'services'   => ['Services Section Image',   'Image shown in the Services section.'],
  ];
  ?>

  <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
    <?php foreach ($image_sections as $key => [$title, $desc]): ?>
    <?php $img_path = $section_images[$key] ?? ''; ?>
    <div class="card p-5">
      <h3 class="text-sm font-semibold mb-0.5"><?= e($title) ?></h3>
      <p class="text-xs mb-4" style="color:hsl(220 20% 55%)"><?= e($desc) ?></p>

      <?php if ($img_path && file_exists(__DIR__ . '/../' . $img_path)): ?>
        <img src="../<?= e($img_path) ?>?v=<?= filemtime(__DIR__.'/../'.$img_path) ?>" alt="<?= e($title) ?>" class="img-preview mb-3">
        <div class="flex gap-2">
          <form method="POST" enctype="multipart/form-data" style="flex:1">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="upload_image">
            <input type="hidden" name="section" value="<?= e($key) ?>">
            <label for="img_<?= e($key) ?>" class="btn-secondary w-full justify-center" style="cursor:pointer;text-align:center">
              <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><polyline points="16 16 12 12 8 16"/><line x1="12" y1="12" x2="12" y2="21"/><path d="M20.39 18.39A5 5 0 0 0 18 9h-1.26A8 8 0 1 0 3 16.3"/></svg>
              Replace
            </label>
            <input type="file" id="img_<?= e($key) ?>" name="image" accept="image/jpeg,image/png,image/gif,image/webp" style="display:none" onchange="this.form.submit()">
          </form>
          <form method="POST" onsubmit="return confirm('Remove this image?')">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="delete_image">
            <input type="hidden" name="section" value="<?= e($key) ?>">
            <button type="submit" class="btn-danger" title="Remove image">
              <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/></svg>
            </button>
          </form>
        </div>
      <?php else: ?>
        <form method="POST" enctype="multipart/form-data">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="upload_image">
          <input type="hidden" name="section" value="<?= e($key) ?>">
          <label for="img_<?= e($key) ?>" class="img-placeholder mb-3" style="cursor:pointer">
            <svg width="28" height="28" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><polyline points="16 16 12 12 8 16"/><line x1="12" y1="12" x2="12" y2="21"/><path d="M20.39 18.39A5 5 0 0 0 18 9h-1.26A8 8 0 1 0 3 16.3"/></svg>
            <span>Click to upload image</span>
          </label>
          <input type="file" id="img_<?= e($key) ?>" name="image" accept="image/jpeg,image/png,image/gif,image/webp" style="display:none" onchange="this.form.submit()">
        </form>
      <?php endif; ?>
    </div>
    <?php endforeach; ?>
  </div>

  <?php endif; ?>

</div><!-- /max-w-6xl -->
<?php endif; ?>

<script>
// ── Sub-tab switching ──
document.querySelectorAll('[data-sub]').forEach(btn => {
  btn.addEventListener('click', () => {
    document.querySelectorAll('[data-sub]').forEach(b => b.classList.remove('active'));
    document.querySelectorAll('[data-sub-panel]').forEach(p => p.style.display = 'none');
    btn.classList.add('active');
    const panel = document.querySelector('[data-sub-panel="' + btn.dataset.sub + '"]');
    if (panel) panel.style.display = '';
  });
});

// ── Generic row removal ──
function removeRow(btn, selector) {
  btn.closest(selector).remove();
}

// ── Add stat row ──
function addStat() {
  const row = document.createElement('div');
  row.className = 'stat-row flex gap-2 items-center';
  row.innerHTML = `
    <input type="number" name="stat_value[]" placeholder="Value" step="0.1" style="width:90px;flex-shrink:0" required>
    <input type="text"   name="stat_suffix[]" placeholder="Suffix" style="width:64px;flex-shrink:0">
    <input type="text"   name="stat_label[]"  placeholder="Label" style="flex:1" required>
    <button type="button" onclick="this.closest('.stat-row').remove()" style="background:transparent;border:none;cursor:pointer;color:hsl(0 80% 65%);flex-shrink:0;padding:4px">
      <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
    </button>`;
  document.getElementById('stats-list').appendChild(row);
}

// ── Add skill row ──
function addSkillRow() {
  const row = document.createElement('div');
  row.className = 'skill-row item-card';
  row.innerHTML = `
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mb-3">
      <div><label>Category Name</label><input type="text" name="skill_category[]" placeholder="Backend" required></div>
      <div><label>Icon (Lucide name)</label><input type="text" name="skill_icon[]" placeholder="server"></div>
      <div class="flex items-end"><button type="button" onclick="removeRow(this, '.skill-row')" class="btn-danger w-full justify-center">Remove</button></div>
    </div>
    <div><label>Skills (comma-separated)</label><input type="text" name="skill_tags[]" placeholder="Python, Django, FastAPI"></div>`;
  document.getElementById('skills-list').appendChild(row);
}

// ── Add project row ──
function addProjectRow() {
  const row = document.createElement('div');
  row.className = 'project-row item-card';
  row.innerHTML = `
    <div class="flex justify-between items-center mb-3">
      <span class="text-xs font-mono uppercase tracking-wider" style="color:hsl(220 20% 50%)">Project</span>
      <button type="button" onclick="removeRow(this, '.project-row')" class="btn-danger" style="padding:0.3rem 0.7rem;font-size:0.72rem">Remove</button>
    </div>
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mb-3">
      <div><label>Project Name</label><input type="text" name="project_name[]" required></div>
      <div><label>Tagline</label><input type="text" name="project_tagline[]"></div>
      <div><label>Your Role</label><input type="text" name="project_role[]"></div>
      <div><label>Live URL</label><input type="url" name="project_link[]" placeholder="https://..."></div>
      <div class="sm:col-span-2"><label>Stack (comma-separated)</label><input type="text" name="project_stack[]" placeholder="Django, React, PostgreSQL"></div>
    </div>
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
      <div><label>Description</label><textarea name="project_desc[]" rows="4"></textarea></div>
      <div><label>Key Features (one per line)</label><textarea name="project_features[]" rows="4"></textarea></div>
    </div>`;
  document.getElementById('projects-list').appendChild(row);
}

// ── Add experience row ──
function addExpRow() {
  const row = document.createElement('div');
  row.className = 'exp-row item-card';
  row.innerHTML = `
    <div class="flex justify-between items-center mb-3">
      <span class="text-xs font-mono uppercase tracking-wider" style="color:hsl(220 20% 50%)">Role</span>
      <button type="button" onclick="removeRow(this, '.exp-row')" class="btn-danger" style="padding:0.3rem 0.7rem;font-size:0.72rem">Remove</button>
    </div>
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mb-3">
      <div class="sm:col-span-2"><label>Job Title</label><input type="text" name="exp_title[]" required></div>
      <div><label>Period</label><input type="text" name="exp_period[]" placeholder="2022 – Present"></div>
      <div class="sm:col-span-3"><label>Company / Organisation</label><input type="text" name="exp_company[]"></div>
    </div>
    <div><label>Description</label><textarea name="exp_desc[]" rows="3"></textarea></div>`;
  document.getElementById('experience-list').appendChild(row);
}

// ── Add service row ──
function addSvcRow() {
  const row = document.createElement('div');
  row.className = 'svc-row item-card';
  row.innerHTML = `
    <div class="flex justify-between items-center mb-3">
      <span class="text-xs font-mono uppercase tracking-wider" style="color:hsl(220 20% 50%)">Service</span>
      <button type="button" onclick="removeRow(this, '.svc-row')" class="btn-danger" style="padding:0.3rem 0.7rem;font-size:0.72rem">Remove</button>
    </div>
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mb-3">
      <div><label>Icon Name</label><input type="text" name="svc_icon[]" placeholder="code-2"></div>
      <div class="sm:col-span-2"><label>Service Title</label><input type="text" name="svc_title[]" required></div>
    </div>
    <div><label>Description</label><textarea name="svc_desc[]" rows="2"></textarea></div>`;
  document.getElementById('services-list').appendChild(row);
}
</script>

</body>
</html>
