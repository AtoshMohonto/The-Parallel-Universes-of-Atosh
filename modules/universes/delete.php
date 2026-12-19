<?php
/**
 * Delete Universe Handler (Admin + POST + CSRF only)
 */
$pdo = get_db();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(route_url('dashboard'));
}
require_csrf();
require_admin(false);

$id = (int)($_POST['id'] ?? 0);
if ($id > 0) {
    $pdo->prepare('DELETE FROM universes WHERE id = ?')->execute([$id]);
    set_flash('info', 'ইউনিভার্সটি স্থায়ীভাবে মুছে ফেলা হয়েছে। / Universe deleted.');
}
redirect(route_url('dashboard'));
