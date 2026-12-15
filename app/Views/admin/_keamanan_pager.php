<?php
/** Navigasi halaman sederhana. Variabel: $page, $pages, $url (callable: nomor halaman → URL). */
if ($pages <= 1) {
    return;
}
$show = array_unique(array_filter([1, $page - 2, $page - 1, $page, $page + 1, $page + 2, $pages], static fn($p) => $p >= 1 && $p <= $pages));
sort($show);
?>
<nav class="ks-pager" aria-label="Halaman">
    <?php if ($page > 1): ?><a href="<?= esc($url($page - 1), 'attr') ?>" aria-label="Sebelumnya">&lsaquo;</a><?php endif; ?>
    <?php $prev = 0; foreach ($show as $p): ?>
        <?php if ($p - $prev > 1): ?><span>…</span><?php endif; ?>
        <?php if ($p === $page): ?><span class="on" aria-current="page"><?= $p ?></span><?php else: ?><a href="<?= esc($url($p), 'attr') ?>"><?= $p ?></a><?php endif; ?>
    <?php $prev = $p; endforeach; ?>
    <?php if ($page < $pages): ?><a href="<?= esc($url($page + 1), 'attr') ?>" aria-label="Berikutnya">&rsaquo;</a><?php endif; ?>
</nav>
