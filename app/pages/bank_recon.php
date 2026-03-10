<?php
declare(strict_types=1);

ensure_module('bank');
$_SESSION['active_module'] = 'Bank';

$t = current_tenant();

$stmts = $t['bank_statements'] ?? [];
$stmts = array_reverse($stmts);

$cashTx = $t['cashbook']['transactions'] ?? [];
$cashTx = array_values(array_filter($cashTx, fn($x) => (string)($x['status'] ?? '') === 'Dipost'));

function tx_label(array $x): string {
  $id = (string)($x['id'] ?? '');
  $tarikh = (string)($x['tarikh'] ?? '');
  $jenis = (string)($x['jenis'] ?? '');
  $pihak = (string)($x['pembayar'] ?? $x['pihak'] ?? '');
  $amt = number_format((float)($x['jumlah'] ?? 0), 2);
  return "{$id} • {$tarikh} • {$jenis} • {$pihak} • RM {$amt}";
}

function match_summary(array $stmt): array {
  $rows = $stmt['rows'] ?? [];
  if (!is_array($rows)) $rows = [];
  $m=0; $u=0;
  foreach ($rows as $r) {
    if (!empty($r['matched_tx'])) $m++; else $u++;
  }
  return [$m,$u];
}
?>

<div class="grid cols-2">
  <div class="card">
    <div class="card-header">
      <div><strong>Muat Naik Penyata Bank</strong></div>
      <div class="muted">CSV mock</div>
    </div>
    <div class="card-body">
      <form method="post" action="<?= h(url('bank/recon')) ?>">
        <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>" />
        <input type="hidden" name="action" value="bank_upload_statement" />
        <div class="form-row">
          <div class="col-12">
            <div class="label">Nama Fail</div>
            <input class="input" name="filename" placeholder="statement_march.csv" />
          </div>
          <div class="col-6">
            <div class="label">Tarikh Mula</div>
            <input class="input" type="date" name="date_from" value="<?= h(date('Y-m-01')) ?>" />
          </div>
          <div class="col-6">
            <div class="label">Tarikh Tamat</div>
            <input class="input" type="date" name="date_to" value="<?= h(date('Y-m-t')) ?>" />
          </div>
        </div>
        <button class="btn btn-primary btn-sm" type="submit">Muat Naik (Mock)</button>
      </form>

      <div class="small-note">Tip: Selepas muat naik, anda boleh padankan transaksi secara manual atau automatik.</div>
    </div>
  </div>

  <div class="card">
    <div class="card-header">
      <div><strong>Senarai Penyata</strong></div>
      <div class="muted"><?= h((string)count($stmts)) ?> penyata</div>
    </div>
    <div class="card-body">

      <?php table_toolbar([
        'filters' => [],
        'quick' => [
          ['text'=>'Cashbook', 'href'=>url('cashbook/worklist'), 'class'=>'secondary'],
        ],
      ]); ?>

      <table class="table datatable">
        <thead>
          <tr>
            <th>ID</th>
            <th>Fail</th>
            <th>Julat</th>
            <th>Baris</th>
            <th>Padan/Tidak</th>
            <th style="width:120px;">Tindakan</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($stmts as $s): ?>
            <?php [$m,$u] = match_summary($s); ?>
            <tr>
              <td><?= h((string)($s['id'] ?? '')) ?></td>
              <td><?= h((string)($s['filename'] ?? '')) ?></td>
              <td><?= h((string)($s['from'] ?? '') . ' → ' . (string)($s['to'] ?? '')) ?></td>
              <td><?= h((string)count($s['rows'] ?? [])) ?></td>
              <td>
                <span class="badge success"><?= h((string)$m) ?> padan</span>
                <span class="badge"><?= h((string)$u) ?> tidak</span>
              </td>
              <td>
                <a class="btn btn-sm btn-outline-dark" href="<?= h(url('bank/recon', ['id'=>$s['id'] ?? ''])) ?>">Buka</a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>

    </div>
  </div>
</div>

<?php
$openId = (string)($_GET['id'] ?? '');
$openStmt = null;
foreach ($stmts as $s) {
  if ((string)($s['id'] ?? '') === $openId) { $openStmt = $s; break; }
}
?>

<?php if ($openStmt): ?>
  <?php [$m,$u] = match_summary($openStmt); ?>
  <div class="card card-pad" style="margin-top:14px;">
    <div style="display:flex; justify-content:space-between; gap:10px; align-items:flex-start; flex-wrap:wrap;">
      <div>
        <div class="h2">Penyata: <?= h((string)($openStmt['id'] ?? '')) ?></div>
        <div class="muted"><?= h((string)($openStmt['filename'] ?? '')) ?> • <?= h((string)($openStmt['from'] ?? '') . ' → ' . (string)($openStmt['to'] ?? '')) ?></div>
      </div>
      <div style="display:flex; gap:8px; align-items:center; flex-wrap:wrap;">
        <span class="badge success"><?= h((string)$m) ?> padan</span>
        <span class="badge"><?= h((string)$u) ?> tidak</span>

        <form method="post" action="<?= h(url('bank/recon', ['id'=>$openId])) ?>" style="display:inline;">
          <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>" />
          <input type="hidden" name="action" value="bank_auto_match" />
          <input type="hidden" name="statement_id" value="<?= h($openId) ?>" />
          <button class="btn btn-sm btn-outline-success" type="submit">Padankan Automatik</button>
        </form>
      </div>
    </div>

    <div class="hr"></div>

    <table class="table datatable">
      <thead>
        <tr>
          <th>Tarikh</th>
          <th>Butiran</th>
          <th style="text-align:right;">Amaun</th>
          <th>Padanan</th>
          <th style="width:260px;">Padankan Manual</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach (($openStmt['rows'] ?? []) as $idx => $r): ?>
          <?php
            $matched = (string)($r['matched_tx'] ?? '');
            $amt = (float)($r['amount'] ?? 0);
          ?>
          <tr>
            <td><?= h((string)($r['date'] ?? '')) ?></td>
            <td><?= h((string)($r['desc'] ?? '')) ?></td>
            <td style="text-align:right;"><?= h(number_format($amt,2)) ?></td>
            <td>
              <?php if ($matched !== ''): ?>
                <span class="badge success">Padan</span>
                <div class="small-note"><?= h($matched) ?></div>
              <?php else: ?>
                <span class="badge">Tidak</span>
              <?php endif; ?>
            </td>
            <td>
              <?php if ($matched !== ''): ?>
                <form method="post" action="<?= h(url('bank/recon', ['id'=>$openId])) ?>" style="display:inline;">
                  <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>" />
                  <input type="hidden" name="action" value="bank_unmatch_row" />
                  <input type="hidden" name="statement_id" value="<?= h($openId) ?>" />
                  <input type="hidden" name="row_index" value="<?= h((string)$idx) ?>" />
                  <button class="btn btn-sm btn-danger" type="submit">Nyahpadan</button>
                </form>
              <?php else: ?>
                <form method="post" action="<?= h(url('bank/recon', ['id'=>$openId])) ?>" style="display:flex; gap:6px; align-items:center;">
                  <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>" />
                  <input type="hidden" name="action" value="bank_match_row" />
                  <input type="hidden" name="statement_id" value="<?= h($openId) ?>" />
                  <input type="hidden" name="row_index" value="<?= h((string)$idx) ?>" />

                  <select class="select select--sm select" name="tx_id" required style="min-width:180px;">
                    <option value="">— Pilih transaksi —</option>
                    <?php foreach ($cashTx as $tx): ?>
                      <option value="<?= h((string)($tx['id'] ?? '')) ?>"><?= h(tx_label($tx)) ?></option>
                    <?php endforeach; ?>
                  </select>

                  <button class="btn btn-sm btn-outline-primary" type="submit">Padan</button>
                </form>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>

    <div class="small-note">Kaedah padanan automatik: amaun sama (±0.01) + tarikh hampir (±2 hari) + arah (Resit vs Pembayaran).</div>
  </div>
<?php endif; ?>
