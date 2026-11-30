<?php /** Optional: $extraJs (raw script block string, built from trusted code only). */ ?>
<?php if (($area ?? 'visitor') === 'admin'): ?>
    </main>
    <footer class="admin-footer">سفارتي — مشروع أكاديمي (جامعة طيبة) · نموذج أولي وليس نظاماً إنتاجياً</footer>
  </div>
<?php elseif (($area ?? '') === 'visitor'): ?>
  </main>
  <footer class="visitor-footer text-center small text-muted py-3">سفارتي — مشروع أكاديمي جماعي، جامعة طيبة · نموذج أولي</footer>
<?php else: ?>
  </main>
<?php endif; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= e(url('assets/js/app.js')) ?>"></script>
<?= $extraJs ?? '' ?>
</body>
</html>
