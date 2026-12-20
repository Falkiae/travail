<?php
/* Onglets communs « Liens cassés » / « Redirections ». $__on = 'todo' | 'done' | 'old' | 'noise' | 'redir'. */
$__lt = isset($groups) ? $groups : null;
$__c = function ($k) use ($__lt) { return $__lt !== null ? count($__lt[$k]) : null; };
$__tabs = array(
  'todo'  => array('À corriger', '/admin/error-logs#todo'),
  'redir' => array('Redirections actives', '/admin/redirections'),
  'done'  => array('Déjà redirigés', '/admin/error-logs#done'),
  'old'   => array('Anciens', '/admin/error-logs#old'),
  'noise' => array('Robots', '/admin/error-logs#noise'),
);
?>
<nav class="kn-tabs lk-tabs" aria-label="Liens">
<?php foreach ($__tabs as $__k => $__t):
  $__n = $__k === 'redir' ? (isset($redir_count) ? $redir_count : (isset($redirections) ? count($redirections) : null)) : $__c($__k); ?>
  <a href="<?= $__t[1] ?>" data-tab="<?= $__k ?>" class="<?= $__on === $__k ? 'on' : '' ?><?= $__k === 'todo' && $__n ? ' kn-tab--warn' : '' ?>"><?= htmlspecialchars($__t[0]) ?><?php if ($__n !== null): ?> <small><?= (int) $__n ?></small><?php endif; ?></a>
<?php endforeach; ?>
</nav>
