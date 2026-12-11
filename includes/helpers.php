<?php
function e(?string $s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function asset(string $path): string { return BASE_URL . '/views/assets/' . ltrim($path, '/'); }
/** Adresse d'une page : url('admin-users') ou url('admin-user-form', ['id' => 3]). Les clés sont dans includes/pages.php. */
function url(string $page, array $query = []): string {
    static $pages = null; $pages ??= require __DIR__ . '/pages.php';
    $path = $pages[$page] ?? 'views/FrontOffice/404.php';
    return BASE_URL . '/' . $path . ($query ? '?' . http_build_query($query) : '');
}
/** Classe CSS "active" si $page correspond à la page courante (navbar / sidebar) */
function navActive(string $page, string $currentPage): string { return $page === $currentPage ? 'active' : ''; }
/** Atelier : état du menu (sidebar Back Office) */
function isActive(string $page, string $currentPage): string { return $page === $currentPage ? 'active' : ''; }
/** Un groupe est ouvert si la page courante appartient à ses pages */
function groupIsExpanded(array $pages, string $currentPage): string { return in_array($currentPage, $pages, true) ? 'true' : 'false'; }
function isOpen(array $pages, string $currentPage): string { return groupIsExpanded($pages, $currentPage) === 'true' ? 'open' : ''; }
function isCollapsed(array $pages, string $currentPage): string { return groupIsExpanded($pages, $currentPage) === 'true' ? '' : 'collapsed'; }
function modules(): array { static $m = null; return $m ??= require __DIR__ . '/modules.php'; }
/** Icônes SVG intégrées (trait, 24x24) — aucune bibliothèque externe */
function icon(string $name, int $size = 24): string {
    static $p = [
      'farm'=>'<path d="M3 21h18M5 21V10l7-6 7 6v11M9 21v-7h6v7"/>',
      'drop'=>'<path d="M12 3c3.6 4.6 6 7.6 6 11a6 6 0 0 1-12 0c0-3.4 2.4-6.4 6-11z"/>',
      'shop'=>'<path d="M4 9l1.2-5h13.6L20 9M4 9v11h16V9M4 9h16M9.5 20v-6h5v6"/>',
      'calendar'=>'<path d="M4 6h16v14H4zM4 11h16M8 3v5M16 3v5M8.5 15.5l2 2 4-4"/>',
      'book'=>'<path d="M4 5a2 2 0 0 1 2-2h13v15H6a2 2 0 0 0-2 2zM4 20a2 2 0 0 0 2 1h13"/>',
      'tool'=>'<path d="M14.5 6.5a4 4 0 0 0 5 5L11 20a2.1 2.1 0 0 1-3-3l8.5-8.5a4 4 0 0 1-2-2z"/>',
      'users'=>'<path d="M9 11a3 3 0 1 0 0-6 3 3 0 0 0 0 6zM3 20c0-3 2.7-5 6-5s6 2 6 5M17 11a2.5 2.5 0 1 0 0-5M18 15c2 .6 3 2 3 5"/>',
      'sun'=>'<circle cx="12" cy="12" r="4"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3M5 5l2 2M17 17l2 2M19 5l-2 2M7 17l-2 2"/>',
      'chip'=>'<rect x="6" y="6" width="12" height="12" rx="1"/><path d="M9 2v4M15 2v4M9 18v4M15 18v4M2 9h4M2 15h4M18 9h4M18 15h4"/>',
      'bell'=>'<path d="M6 17v-6a6 6 0 1 1 12 0v6l1.5 2h-15zM10 21h4"/>',
      'search'=>'<circle cx="11" cy="11" r="6.5"/><path d="M20 20l-4.2-4.2"/>',
      'menu'=>'<path d="M4 7h16M4 12h16M4 17h16"/>',
      'arrow'=>'<path d="M5 12h14M13 6l6 6-6 6"/>',
      'leaf'=>'<path d="M5 19C5 10 10 5 20 4c0 10-5 15-13 15M5 19c3-5 6-8 10-10"/>',
      'bolt'=>'<path d="M13 2L5 14h6l-1 8 8-12h-6z"/>',
      'home'=>'<path d="M4 11l8-7 8 7v9H4zM10 20v-5h4v5"/>',
      'grid'=>'<rect x="4" y="4" width="7" height="7"/><rect x="13" y="4" width="7" height="7"/><rect x="4" y="13" width="7" height="7"/><rect x="13" y="13" width="7" height="7"/>',
      'out'=>'<path d="M14 4h6v6M20 4l-9 9M18 14v6H4V6h6"/>',
      'check'=>'<path d="M5 12.5l4.5 4.5L19 7.5"/>',
      'x'=>'<path d="M6 6l12 12M18 6L6 18"/>',
      'pin'=>'<path d="M12 21s7-6 7-11a7 7 0 1 0-14 0c0 5 7 11 7 11z"/><circle cx="12" cy="10" r="2.5"/>',
      'handshake'=>'<path d="M3 12l4-4 4 2 3-2 5 4M3 12l5 5 2-1 2 2 3-2 3 1 3-3M3 12v-1M21 12v-1"/>',
      'cart'=>'<circle cx="9" cy="20" r="1.4"/><circle cx="18" cy="20" r="1.4"/><path d="M3 4h2.6l2.2 11h10.4l2-8H7"/>',
      'mail'=>'<rect x="3" y="5" width="18" height="14" rx="1"/><path d="M3 7l9 7 9-7"/>',
    ];
    return '<svg class="ic" width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.($p[$name] ?? '').'</svg>';
}
/** Pastille de statut colorée selon la valeur */
function chip(string $v): string {
    $ok = ['Actif','Active','Publié','Confirmée','Disponible','Oui','Auto','Administrateur'];
    $info = ['Planifié','Manuel','Agriculteur','Technicien','Acheteur'];
    $cls = in_array($v, $ok, true) ? 'ok' : (in_array($v, $info, true) ? 'info' : 'off');
    return '<span class="chip '.$cls.'">'.e($v).'</span>';
}

/** Initiales : 1re lettre du prénom + 1re lettre du nom (une seule lettre si le nom n'a qu'un mot) */
function initials(string $name): string {
    $parts = preg_split('/\s+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY);
    if (!$parts) return '?';
    $i = mb_strtoupper(mb_substr($parts[0], 0, 1));
    if (count($parts) > 1) $i .= mb_strtoupper(mb_substr(end($parts), 0, 1));
    return $i;
}
/** URL publique de la photo de profil (nom de fichier contrôlé), ou null */
function avatarUrl(?string $file): ?string {
    return ($file && preg_match('/^u\d+_[a-f0-9]{12}\.(jpg|png|webp)$/', $file)) ? BASE_URL . '/uploads/avatars/' . $file : null;
}
/** Pastille ronde : photo si elle existe, sinon initiales. $size : '', 'lg' ou 'xl' */
function avatarHtml(array $u, string $size = ''): string {
    $src = avatarUrl($u['photo'] ?? null);
    $inner = $src ? '<img src="'.e($src).'" alt="">' : '<span>'.e(initials((string)($u['name'] ?? ''))).'</span>';
    return '<span class="avatar'.($size ? ' '.$size : '').'">'.$inner.'</span>';
}


/* ---------- Sécurité : CSRF + messages flash (atelier Sessions et Sécurité) ---------- */
function csrfToken(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(32)); }
function csrfField(): string { return '<input type="hidden" name="csrf" value="' . e(csrfToken()) . '">'; }
function csrfValid(): bool { return hash_equals(csrfToken(), (string) ($_POST['csrf'] ?? '')); }
function flash(string $type, string $text): void { $_SESSION['flash'] = ['type' => $type, 'text' => $text]; }
function takeFlash(): ?array { $f = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $f; }
/** Détruit la session ET supprime le cookie PHPSESSID. */
function destroySession(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $c = session_get_cookie_params();
        setcookie(session_name(), '', ['expires' => time() - 42000, 'path' => $c['path'], 'domain' => $c['domain'], 'secure' => $c['secure'], 'httponly' => true, 'samesite' => 'Lax']);
    }
    if (session_status() === PHP_SESSION_ACTIVE) session_destroy();
}

/* ---------- Contrôle d'accès (atelier Sessions et Sécurité) ---------- */
/** Exige une session ouverte, sinon redirection vers la connexion. */
function requireAuth(): array
{
    if (empty($_SESSION['user'])) { header('Location: ' . url('login')); exit; }
    return $_SESSION['user'];
}
/** Exige un rôle précis (ex. « Administrateur »), sinon réponse HTTP 403. */
function requireRole(string $role): array
{
    $u = requireAuth();
    if (($u['role'] ?? '') !== $role) { require dirname(__DIR__) . '/views/FrontOffice/403.php'; exit; }
    return $u;
}
/** Redirige vers une page puis arrête le script (POST → Redirect → GET). */
function redirect(string $page, array $query = []): never { header('Location: ' . url($page, $query)); exit; }

/* ---------- E-mails (mot de passe oublié) ---------- */
/** Envoi SMTP intégré (sans bibliothèque) : STARTTLS (port 587) ou SSL (port 465). Renvoie true si le serveur a accepté le message. */
function smtpSend(string $to, string $subject, string $body): bool {
    $host = MAIL_SMTP_HOST; $port = defined('MAIL_SMTP_PORT') ? (int) MAIL_SMTP_PORT : 587; $secure = defined('MAIL_SMTP_SECURE') ? MAIL_SMTP_SECURE : 'tls';
    $user = defined('MAIL_SMTP_USER') ? MAIL_SMTP_USER : ''; $pass = defined('MAIL_SMTP_PASS') ? MAIL_SMTP_PASS : '';
    $from = $user !== '' ? $user : (defined('MAIL_FROM') ? MAIL_FROM : 'no-reply@localhost');   // Gmail impose l'expéditeur = le compte
    $fp = @stream_socket_client(($secure === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $port, $errno, $errstr, 10);
    $GLOBALS['smtp_error'] = '';
    if (!$fp) { $GLOBALS['smtp_error'] = 'Connexion impossible à ' . $host . ':' . $port . ' (' . $errstr . ')'; return false; }
    stream_set_timeout($fp, 10);
    $read = function () use ($fp): string {
        $r = '';
        while (($l = fgets($fp, 515)) !== false) { $r .= $l; if (strlen($l) < 4 || $l[3] === ' ') break; }
        return $r;
    };
    $cmd = function (string $c, string $ok) use ($fp, $read): bool {
        if ($c !== '') fwrite($fp, $c . "\r\n");
        $reply = $read();
        if (str_starts_with($reply, $ok)) return true;
        $GLOBALS['smtp_error'] = trim($reply) ?: 'Pas de réponse du serveur';   // réponse du serveur (jamais la commande, qui peut contenir le mot de passe)
        return false;
    };
    $ehlo = 'EHLO ' . (preg_replace('/[^a-z0-9.-]/i', '', $_SERVER['SERVER_NAME'] ?? 'localhost') ?: 'localhost');
    $okAll = $cmd('', '220') && $cmd($ehlo, '250');
    if ($okAll && $secure === 'tls') {
        $okAll = $cmd('STARTTLS', '220');
        if ($okAll && !@stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) { $GLOBALS['smtp_error'] = 'Échec du chiffrement TLS (extension openssl désactivée dans php.ini ?)'; $okAll = false; }
        $okAll = $okAll && $cmd($ehlo, '250');
    }
    if ($okAll && $user !== '') $okAll = $cmd('AUTH LOGIN', '334') && $cmd(base64_encode($user), '334') && $cmd(base64_encode($pass), '235');
    $okAll = $okAll && $cmd('MAIL FROM:<' . $from . '>', '250') && $cmd('RCPT TO:<' . $to . '>', '25') && $cmd('DATA', '354');   // $to est une adresse déjà validée (filter_var)
    if ($okAll) {
        $msg = 'From: ' . APP_NAME . ' <' . $from . ">\r\nTo: <" . $to . ">\r\nSubject: =?UTF-8?B?" . base64_encode($subject) . "?=\r\nDate: " . date('r') . "\r\nMIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode($body));
        fwrite($fp, $msg . "\r\n.\r\n");
        $okAll = str_starts_with($read(), '250');
    }
    @fwrite($fp, "QUIT\r\n"); @fclose($fp);
    return $okAll;
}

/** Envoie un e-mail texte : par SMTP si MAIL_SMTP_HOST est défini dans config.php, sinon par mail() de PHP. Si l'envoi échoue (XAMPP non configuré), le message est gardé dans app/storage/mails/ (dossier protégé par .htaccess). */
function sendMail(string $to, string $subject, string $body): bool {
    if (defined('MAIL_SMTP_HOST') && MAIL_SMTP_HOST !== '') {
        $sent = smtpSend($to, $subject, $body);
    } else {
        $from = defined('MAIL_FROM') ? MAIL_FROM : 'no-reply@localhost';
        $headers = 'From: ' . APP_NAME . ' <' . $from . ">\r\nContent-Type: text/plain; charset=UTF-8\r\n";
        $sent = @mail($to, '=?UTF-8?B?' . base64_encode($subject) . '?=', $body, $headers);
    }
    if (!$sent) {
        $dir = __DIR__ . '/../storage/mails';
        if (!is_dir($dir)) @mkdir($dir, 0755, true);
        @file_put_contents($dir . '/' . date('Ymd-His') . '-' . bin2hex(random_bytes(3)) . '.txt', (!empty($GLOBALS['smtp_error']) ? 'ERREUR ENVOI SMTP : ' . $GLOBALS['smtp_error'] . "\n\n" : '') . "To: $to\nSubject: $subject\n\n$body");
    }
    return $sent;
}

/** Adresse complète (absolue) d'une page, pour les liens envoyés par e-mail. APP_URL (config) = adresse du dossier du projet ; sinon on la déduit de la requête. */
function absoluteUrl(string $page, array $query = []): string {
    if (defined('APP_URL') && APP_URL !== '') return rtrim(APP_URL, '/') . '/index.php?' . http_build_query(['page' => $page] + $query);
    return (!empty($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . url($page, $query);   // url() contient déjà le dossier du projet
}

/** La requête vient-elle de la machine du serveur elle-même (XAMPP en local) ? Faux derrière un proxy. Sert uniquement au mode démo du « mot de passe oublié ». */
function isLocalClient(): bool {
    if (defined('MAIL_DEV_LINK') && MAIL_DEV_LINK === false) return false;
    if (!empty($_SERVER['HTTP_X_FORWARDED_FOR']) || !empty($_SERVER['HTTP_FORWARDED'])) return false;
    return in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
}

/** Nombre lisible : 12,5 (pas de zéros inutiles). Utilisé pour les surfaces en hectares. */
function fmtNum($n): string { return rtrim(rtrim(number_format((float) $n, 2, ',', ' '), '0'), ','); }
/** Prix en dinars tunisiens : 2.5 => « 2,500 DT ». */
function dt(float|int|string|null $v): string { return number_format((float) $v, 3, ',', ' ') . ' DT'; }
/** Quantité sans décimales inutiles : 120 => « 120 ». */
function qty(float|int|string|null $v): string { return rtrim(rtrim(number_format((float) $v, 2, ',', ' '), '0'), ','); }

/** Réponse 403 (accès refusé) ou 404 (introuvable) puis arrêt du script. */
function forbidden(): never { require dirname(__DIR__) . '/views/FrontOffice/403.php'; exit; }
function notFound(): never { require dirname(__DIR__) . '/views/FrontOffice/404.php'; exit; }

/** Nombre de produits différents dans le panier (le panier est gardé en session). */
function cartCount(): int { return count($_SESSION['cart'] ?? []); }
/** URL publique de la photo d'un produit téléversée (nom de fichier contrôlé), ou null. */
function productImageUrl(?string $file): ?string {
    return ($file && preg_match('/^p_[a-f0-9]{12}\.(jpg|png|webp)$/', $file)) ? BASE_URL . '/uploads/products/' . $file : null;
}
/** URL publique de la photo d'un équipement téléversée (nom de fichier contrôlé), ou null. */
function equipmentImageUrl(?string $file): ?string {
    return ($file && preg_match('/^e_[a-f0-9]{12}\.(jpg|png|webp)$/', $file)) ? BASE_URL . '/uploads/equipment/' . $file : null;
}
/** Photo d'un équipement : la photo téléversée, sinon une vignette avec l'icône « outil ». $it : ligne equipment. */
function equipmentPhoto(array $it): string {
    if ($src = equipmentImageUrl($it['photo'] ?? null)) return '<img class="eq-img" src="' . e($src) . '" alt="' . e((string) $it['name']) . '" loading="lazy">';
    return '<span class="eq-img eq-noimg" aria-hidden="true">' . icon('tool', 40) . '</span>';
}
/** Photo d'un produit : la photo téléversée si elle existe ; sinon l'emoji, que marketplace.js remplace par une photo trouvée sur Wikipédia (data-photo-*). $p : ligne product. */
function productPhoto(array $p): string {
    require_once __DIR__ . '/../models/Product.php';
    $emoji = Product::emoji((string) $p['name'], (string) ($p['category'] ?? ''));
    if ($src = productImageUrl($p['image'] ?? null)) return '<img class="mp-img" src="' . e($src) . '" alt="' . e((string) $p['name']) . '" loading="lazy">';
    return '<span class="mp-emoji mp-auto-photo" data-photo-name="' . e((string) $p['name']) . '">' . $emoji . '</span>';
}

/** Le panier et l'achat sont ouverts à tous (visiteur ou compte connecté, agriculteur compris) ; seul l'achat de son propre produit est refusé (CartController / OrderController). */
function canBuy(): bool { return true; }
/** Vendre un produit : tout compte connecté sauf « Acheteur ». */
function canSell(): bool { return !empty($_SESSION['user']) && ($_SESSION['user']['role'] ?? '') !== 'Acheteur'; }

/** URL publique du logo d'un partenaire : fichier téléversé (nom contrôlé, d'anciennes données peuvent contenir « uploads/partners/x »), ou adresse https, ou null. */
function partnerLogoUrl(?string $logo): ?string {
    $logo = trim((string) $logo);
    if ($logo === '') return null;
    if (preg_match('~^https://[^\s"\'<>]+$~i', $logo)) return $logo;
    $file = basename($logo);
    return preg_match('/^[A-Za-z0-9_-]{4,40}\.(jpg|png|webp)$/', $file) ? BASE_URL . '/uploads/partners/' . $file : null;
}
