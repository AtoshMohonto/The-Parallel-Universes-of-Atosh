  </main>

  <!-- Global Footer -->
  <footer class="no-print relative z-10 border-t border-white/10 mt-auto py-6">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs muted-text">
      <div class="flex items-center gap-2">
        <span>🌌</span>
        <span data-bn="দ্য প্যারালাল ইউনিভার্স অফ অতশ — সব স্বপ্ন ও বাস্তবতার ব্যক্তিগত কন্ট্রোল রুম"
              data-en="The Parallel Universes of Atosh — Personal Control Room for Every Dream &amp; Reality">
          <?= current_lang() === 'en'
              ? 'The Parallel Universes of Atosh — Personal Control Room for Every Dream & Reality'
              : 'দ্য প্যারালাল ইউনিভার্স অফ অতশ — সব স্বপ্ন ও বাস্তবতার ব্যক্তিগত কন্ট্রোল রুম' ?>
        </span>
      </div>
      <div class="flex items-center gap-4">
        <a href="<?= e(FB_GROUP_URL) ?>" target="_blank" rel="noopener noreferrer" class="hover:text-cyan-400 transition-colors"
           data-bn="ফেসবুক গ্রুপ ↗" data-en="Facebook Group ↗">Facebook Group ↗</a>
        <a href="<?= e(route_url('savings')) ?>" class="hover:text-cyan-400 transition-colors"
           data-bn="বাজেট হিসাব" data-en="Budget">Budget</a>
        <span class="opacity-60">v<?= e(APP_VERSION) ?></span>
      </div>
    </div>
  </footer>

  <!-- Floating Quick-Add Button (Mobile friendly) -->
  <button type="button"
          onclick="openQuickSparkModal()"
          class="no-print fixed bottom-5 right-5 sm:hidden z-30 w-14 h-14 rounded-full bg-gradient-to-br from-indigo-500 to-cyan-400 text-white text-2xl shadow-2xl shadow-indigo-500/40 flex items-center justify-center active:scale-95 transition-transform"
          aria-label="Add Dream / Idea Spark">
    ✨
  </button>

  <!-- Global Quick-Add Dream / Idea Spark Modal -->
  <div id="quick-spark-modal" class="modal-backdrop hidden no-print" role="dialog" aria-modal="true" aria-labelledby="spark-modal-title">
    <div class="modal-panel max-w-lg w-full">
      <div class="flex items-start justify-between gap-3 mb-5">
        <div>
          <h2 id="spark-modal-title" class="text-xl font-display font-bold flex items-center gap-2">
            <span>✨</span>
            <span data-bn="হঠাৎ আসা আইডিয়া বা স্বপ্ন যোগ করুন" data-en="Add Dream / Idea Spark">
              <?= current_lang() === 'en' ? 'Add Dream / Idea Spark' : 'হঠাৎ আসা আইডিয়া বা স্বপ্ন যোগ করুন' ?>
            </span>
          </h2>
          <p class="text-xs muted-text mt-1"
             data-bn="মাথায় আসা যেকোনো নতুন স্বপ্ন এখনই সংরক্ষণ করুন, পরে রোডম্যাপ বানাবেন।"
             data-en="Capture sudden inspiration instantly — flesh out roadmap steps later.">
            <?= current_lang() === 'en'
                ? 'Capture sudden inspiration instantly — flesh out roadmap steps later.'
                : 'মাথায় আসা যেকোনো নতুন স্বপ্ন এখনই সংরক্ষণ করুন, পরে রোডম্যাপ বানাবেন।' ?>
          </p>
        </div>
        <button type="button" onclick="closeQuickSparkModal()" class="icon-pill w-8 h-8 text-lg leading-none">&times;</button>
      </div>

      <form id="quick-spark-form" class="space-y-4">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div>
            <label class="form-label" data-bn="শিরোনাম (বাংলা) *" data-en="Title (Bengali) *">শিরোনাম (বাংলা) *</label>
            <input type="text" name="title_bn" required class="form-input" placeholder="যেমন: ছাদবাগান ক্যাফে আইডিয়া">
          </div>
          <div>
            <label class="form-label" data-bn="শিরোনাম (English) *" data-en="Title (English) *">Title (English) *</label>
            <input type="text" name="title_en" required class="form-input" placeholder="e.g. Rooftop Acoustic Cafe">
          </div>
        </div>

        <div class="grid grid-cols-3 gap-3">
          <div>
            <label class="form-label" data-bn="আইকন" data-en="Icon">Icon</label>
            <input type="text" name="icon" value="✨" maxlength="10" class="form-input text-center text-xl">
          </div>
          <div class="col-span-2">
            <label class="form-label" data-bn="ক্যাটাগরি" data-en="Category">Category</label>
            <select name="category" class="form-input">
              <?php foreach (get_categories_list() as $catKey => $catMeta): ?>
                <option value="<?= e($catKey) ?>"><?= e($catMeta['bn'] . ' / ' . $catMeta['en']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div>
            <label class="form-label" data-bn="আনুমানিক বাজেট (৳)" data-en="Target Budget (BDT ৳)">আনুমানিক বাজেট (৳)</label>
            <input type="number" name="target_budget" min="0" step="100" value="0" class="form-input" placeholder="25000">
          </div>
          <div>
            <label class="form-label" data-bn="ধরন" data-en="Type">ধরন</label>
            <select name="is_idea_spark" class="form-input">
              <option value="1" selected data-bn="✨ হঠাৎ আসা আইডিয়া (Spark)" data-en="✨ Idea Spark">✨ Idea Spark</option>
              <option value="0" data-bn="🪐 মূল প্যারালাল ইউনিভার্স" data-en="🪐 Core Universe">🪐 Core Universe</option>
            </select>
          </div>
        </div>

        <div>
          <label class="form-label" data-bn="প্রাথমিক নোট / স্বপ্ন বিবরণ" data-en="Initial Notes / Dream Description">প্রাথমিক নোট / স্বপ্ন বিবরণ</label>
          <textarea name="description" rows="3" class="form-input" placeholder="এই আইডিয়াটি কীভাবে কাজ করবে? কেন এটি আপনার জন্য গুরুত্বপূর্ণ?"></textarea>
        </div>

        <div class="flex items-center justify-end gap-2 pt-2">
          <button type="button" onclick="closeQuickSparkModal()" class="btn-glass px-4 py-2 text-sm" data-bn="বাতিল" data-en="Cancel">Cancel</button>
          <button type="submit" class="btn-primary px-5 py-2 text-sm" data-bn="সংরক্ষণ করুন 🚀" data-en="Save Spark 🚀">Save Spark 🚀</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Toast Container -->
  <div id="toast-container" class="fixed bottom-5 left-1/2 -translate-x-1/2 z-50 flex flex-col gap-2 items-center pointer-events-none no-print"></div>

  <!-- App JavaScript -->
  <script src="<?= e(base_url('assets/js/app.js?v=' . APP_VERSION)) ?>"></script>
  <script>
    if ('serviceWorker' in navigator) {
      navigator.serviceWorker.register('<?= e(base_url('sw.js')) ?>').catch(function(){});
    }
  </script>
</body>
</html>
