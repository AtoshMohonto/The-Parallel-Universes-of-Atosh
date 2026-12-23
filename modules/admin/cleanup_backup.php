<?php
/**
 * Admin Partial: Bulk Demo/Dummy Data Cleanup & Full JSON Backup Download
 */
?>
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
  <!-- One-Click JSON Backup -->
  <div class="glass-card rounded-2xl p-6 space-y-4">
    <h2 class="font-display font-bold text-lg flex items-center gap-2">💾 ফুল ডাটাবেস JSON ব্যাকআপ</h2>
    <p class="text-xs sm:text-sm secondary-text leading-relaxed">
      যেকোনো বাল্ক ডিলিট বা Hostinger মাইগ্রেশনের আগে সব ইউনিভার্স, রোডম্যাপ, ব্লগ/সিদ্ধান্ত, মিডিয়া লিস্ট, প্ল্যান, গীতা স্কুল ও পার্সোনাল ফাইন্যান্সের একটি নিরাপদ ব্যাকআপ ডাউনলোড করে রাখুন।
    </p>
    <form method="post">
      <?= csrf_field() ?>
      <input type="hidden" name="admin_action" value="export_backup">
      <button type="submit" class="btn-primary px-5 py-2.5 text-sm">
        ⬇️ Download Full JSON Backup
      </button>
    </form>
  </div>

  <!-- Quick Demo Purge Warning -->
  <div class="glass-card rounded-2xl p-6 border border-rose-400/35 bg-rose-500/5 space-y-3">
    <h2 class="font-display font-bold text-lg text-rose-300">🧹 ডামি / বাল্ক ডেটা ক্লিনআপ নির্দেশনা</h2>
    <p class="text-xs sm:text-sm secondary-text leading-relaxed">
      নিচের তালিকা থেকে যেকোনো ডামি বা অপ্রয়োজনীয় ইউনিভার্স সিলেক্ট করে একসাথে মুছে ফেলতে পারবেন। নিরাপত্তার জন্য <strong>DELETE</strong> লিখে কনফার্ম করতে হবে — আর কাজটি <strong>Audit Log</strong>-এ সংরক্ষিত থাকবে।
    </p>
    <div class="text-xs text-amber-300">
      💡 ডিফল্ট Demo চিহ্নিত ইউনিভার্সগুলো (<code>#1, #2, #4, #14, #15</code>) আগেই বাছাই করা আছে — আপনি চাইলে টিক পরিবর্তন করতে পারেন!
    </div>
  </div>
</div>

<!-- Bulk Universe Delete Table -->
<form method="post" class="glass-card rounded-2xl overflow-hidden">
  <?= csrf_field() ?>
  <input type="hidden" name="admin_action" value="bulk_delete_universes">
  <div class="p-4 border-b border-white/10 flex flex-wrap items-center justify-between gap-3">
    <h3 class="font-display font-bold text-base">ইউনিভার্স নির্বাচন করুন (স্থায়ীভাবে মুছে ফেলা হবে)</h3>
    <div class="flex items-center gap-2 text-xs">
      <button type="button" onclick="document.querySelectorAll('.bulk-demo-chk').forEach(c=>c.checked=c.dataset.isDemo==='1')" class="btn-glass px-3 py-1">শুধু Demo বাছুন</button>
      <button type="button" onclick="document.querySelectorAll('.bulk-demo-chk').forEach(c=>c.checked=false)" class="btn-glass px-3 py-1">সব বাদ দিন</button>
    </div>
  </div>

  <div class="overflow-x-auto max-h-[420px] overflow-y-auto">
    <table class="w-full text-xs sm:text-sm text-left">
      <thead class="text-xs uppercase muted-text border-b border-white/10 bg-white/5 sticky top-0">
        <tr>
          <th class="py-2.5 px-4 w-10">✓</th>
          <th class="py-2.5 px-4">ইউনিভার্স</th>
          <th class="py-2.5 px-4">ধরন</th>
          <th class="py-2.5 px-4">কন্টেন্ট</th>
          <th class="py-2.5 px-4">ট্যাগ</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-white/10">
        <?php foreach ($allUniverses as $u):
            $isDemo = (int)($u['is_demo'] ?? 0) === 1;
            $cnt = (int)$u['roadmap_total'] + (int)$u['equipment_total'] + (int)$u['obstacles_total'] + (int)($u['posts_total'] ?? 0);
        ?>
          <tr class="hover:bg-white/5">
            <td class="py-2.5 px-4">
              <input type="checkbox" name="universe_ids[]" value="<?= (int)$u['id'] ?>"
                     class="bulk-demo-chk" data-is-demo="<?= $isDemo ? '1' : '0' ?>"
                     <?= $isDemo ? 'checked' : '' ?>>
            </td>
            <td class="py-2.5 px-4 font-semibold">#<?= (int)$u['id'] ?> <?= e($u['icon'] . ' ' . universe_title($u, $lang)) ?></td>
            <td class="py-2.5 px-4"><?= render_type_badge((string)($u['universe_type'] ?? 'active_career')) ?></td>
            <td class="py-2.5 px-4 text-xs muted-text"><?= $cnt ?> items</td>
            <td class="py-2.5 px-4">
              <?php if ($isDemo): ?>
                <span class="glass-badge badge-amber">Demo</span>
              <?php else: ?>
                <span class="glass-badge badge-emerald">Real</span>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <div class="p-4 border-t border-white/10 bg-rose-500/5 flex flex-wrap items-center justify-between gap-3">
    <div class="flex items-center gap-2 text-xs">
      <label class="font-semibold text-rose-300">কনফার্ম করতে লিখুন <code>DELETE</code>:</label>
      <input type="text" name="confirm_word" required placeholder="DELETE" class="form-input text-xs py-1.5 px-3 w-32">
    </div>
    <button type="submit" class="btn-danger px-5 py-2 text-xs font-bold">
      🗑️ নির্বাচিত ইউনিভার্সগুলো স্থায়ীভাবে মুছুন
    </button>
  </div>
</form>
