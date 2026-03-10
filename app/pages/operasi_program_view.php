<?php
$_SESSION['active_module'] = 'Operasi PBT';

$t = current_tenant();
$id = trim((string)($_GET['id'] ?? ''));
$tab = strtolower(trim((string)($_GET['tab'] ?? 'bajet')));

if ($id === '') {
  flash('danger', 'ID program tidak sah.');
  redirect(url('operasi/utama'));
}

$program = null;
foreach (($t['operasi_programs'] ?? []) as $p) {
  if ((string)($p['id'] ?? '') === $id) { $program = $p; break; }
}
if (!$program) {
  flash('danger', 'Program tidak ditemui.');
  redirect(url('operasi/utama'));
}

$dept = strtoupper((string)($program['dept'] ?? ''));
$deptLabel = operasi_dept_label($dept);
$groupName = operasi_group_name_for_dept($dept);
$groupCode = operasi_group_code_for_dept($dept);

if (!user_can_access_dept($dept) && !is_council_wide_role() && current_user_role() !== 'Admin Sistem') {
  flash('danger', 'Akses ditolak: jabatan tidak sepadan dengan profil anda.');
  redirect(url('operasi/utama'));
}

$status = (string)($program['status'] ?? 'Draf');
$role = current_user_role();
$dim = $program['dimensi'] ?? ['kw'=>'','jabatan'=>'','projek'=>'','lokasi'=>''];
$tot = operasi_program_totals($program);

$budgetTotal = operasi_program_budget_total($program);
$hasilItemsTotal = operasi_program_hasil_total($program);

$implikasi = (string)($program['implikasi_kewangan'] ?? 'Ada');
if (!in_array($implikasi, ['Tiada','Ada'], true)) $implikasi = 'Ada';
$fungsi = trim((string)($program['fungsi'] ?? ''));

$canSubmitReview = ($implikasi === 'Tiada') || ($budgetTotal > 0);
$allLinesApproved = true;
if ($implikasi === 'Ada') {
  foreach (($program['bajet_lines'] ?? []) as $ln) {
    if (empty($ln['approved'])) { $allLinesApproved = false; break; }
  }
  if ($allLinesApproved) {
    foreach (($program['hasil_lines'] ?? []) as $ln) {
      if (empty($ln['approved'])) { $allLinesApproved = false; break; }
    }
  }
}

// Perolehan hanya dibuka selepas bajet diluluskan & program dipos (aktif).
$budgetReady = operasi_program_budget_ready($program);
$kbStatus = operasi_program_kebenaran_status($program);
$kbApproved = operasi_program_kebenaran_ready($program);

// Perolehan hanya dibuka selepas bajet aktif + kebenaran belanja diluluskan.
$perolehanEnabled = operasi_program_perolehan_ready($program);

// Jika tiada implikasi kewangan, fokus kepada laporan sahaja.
if ($implikasi === 'Tiada') {
  if (!in_array($tab, ['laporan'], true)) $tab = 'laporan';
}

// Tab yang disokong di paparan program
$allowedTabs = ['bajet','kebenaran','perolehan','transaksi','laporan'];
if (!in_array($tab, $allowedTabs, true)) $tab = ($implikasi === 'Tiada') ? 'laporan' : 'bajet';

// Kunci tab perolehan sehingga program dipos.
if ($tab === 'perolehan' && !$perolehanEnabled) {
  flash('info', 'Perolehan terkunci sehingga Program Dipost + Kebenaran Belanja Diluluskan.');
  redirect(url('operasi/program_view', ['id'=>$id, 'tab'=>'kebenaran']));
}

// Related PR & Cash
$prs = [];
$prMap = [];
foreach (($t['procurement_pr'] ?? []) as $pr) {
  $prId = (string)($pr['id'] ?? '');
  if ($prId !== '') $prMap[$prId] = $pr;
  if ((string)($pr['program_id'] ?? '') === $id) $prs[] = $pr;
}

// Related Iklan/Pembida/Anugerah (dikunci bawah program)
$adverts = [];
$bidders = [];
$awards = [];
$advMap = [];
foreach (($t['procurement_adverts'] ?? []) as $a) {
  $aProg = (string)($a['program_id'] ?? '');
  $prId = (string)($a['pr_id'] ?? '');
  if ($aProg === '' && $prId !== '' && isset($prMap[$prId])) {
    $aProg = (string)($prMap[$prId]['program_id'] ?? '');
  }
  if ($aProg !== $id) continue;
  $adverts[] = $a;
  $aid = (string)($a['id'] ?? '');
  if ($aid !== '') $advMap[$aid] = $a;
}
foreach (($t['procurement_bidders'] ?? []) as $b) {
  $aid = (string)($b['advert_id'] ?? '');
  if ($aid !== '' && isset($advMap[$aid])) $bidders[] = $b;
}
foreach (($t['procurement_awards'] ?? []) as $aw) {
  $aid = (string)($aw['advert_id'] ?? '');
  if ($aid !== '' && isset($advMap[$aid])) $awards[] = $aw;
}
$txs = [];
foreach (($t['cashbook']['transactions'] ?? []) as $tx) {
  if ((string)($tx['program_id'] ?? '') === $id) $txs[] = $tx;
}


// Transaksi hanya dibuka selepas perolehan lengkap (Anugerah Dipost).
$awardPosted = false;
foreach ($awards as $aw) {
  if ((string)($aw['status'] ?? '') === 'Dipost') { $awardPosted = true; break; }
}
$transaksiEnabled = $perolehanEnabled && $awardPosted;

// Kunci tab Transaksi sehingga ada Anugerah Dipost (perolehan lengkap).
if ($tab === 'transaksi' && !$transaksiEnabled) {
  if (!$perolehanEnabled) {
    flash('info', 'Transaksi terkunci. Sila lengkapkan Bajet + Kebenaran Belanja dahulu.');
    redirect(url('operasi/program_view', ['id'=>$id, 'tab'=>'kebenaran']));
  }
  flash('info', 'Transaksi hanya dibuka selepas Anugerah Dipost.');
  redirect(url('operasi/program_view', ['id'=>$id, 'tab'=>'perolehan']));
}

// Stepper ringkas
$steps = [
  ['label' => 'Penyedia (Jabatan)', 'done' => true],
  ['label' => 'Penyemak (Jabatan)', 'done' => !empty($program['disemak_pada'] ?? '')],
  ['label' => 'Pelulus (Majlis)', 'done' => !empty($program['dilulus_pada'] ?? '')],
  ['label' => 'Pos (Majlis)', 'done' => !empty($program['dipos_pada'] ?? '')],
  ['label' => 'Kebenaran Belanja', 'done' => ($implikasi === 'Tiada') ? true : ($kbApproved ?? false)],
];

function tab_link(string $id, string $tab, string $label, bool $active): string {
  $cls = 'tab' . ($active ? ' is-active' : '');
  return '<a class="' . $cls . '" href="' . h(url('operasi/program_view', ['id'=>$id, 'tab'=>$tab])) . '">' . h($label) . '</a>';
}

?>

<div class="tabs">
  <a class="tab" href="<?= h(url('operasi/utama')) ?>">← Organisasi</a>
  <a class="tab" href="<?= h(url('operasi/dept', ['dept'=>$dept])) ?>">Dashboard Jabatan</a>
  <a class="tab is-active" href="<?= h(url('operasi/programs', ['dept'=>$dept])) ?>">Program &amp; Bajet</a>
  <a class="tab" href="<?= h(url('operasi/perb_budget', ['group'=>$groupCode])) ?>">Ringkasan Bajet</a>
  <a class="tab" href="<?= h(url('operasi/kebenaran_belanja', ['dept'=>$dept])) ?>">Kebenaran Belanja</a>
  <div style="margin-left:auto"></div>
  <span class="badge info"><?= h($groupName) ?></span>
</div>

<div class="card card-pad">
  <div style="display:flex; justify-content:space-between; gap:12px; align-items:flex-start;">
    <div>
      <div class="h2">Program: <?= h($id) ?></div>
      <div class="muted"><?= h($deptLabel) ?> • Kod: <strong><?= h($dept) ?></strong></div>
      <div style="margin-top:6px">Status: <span class="badge <?= h(workflow_badge_class($status)) ?>"><?= h(workflow_label($status)) ?></span></div>
      <div class="muted" style="margin-top:6px;">Jangka Masa: <strong><?= h((string)($program['mula'] ?? '')) ?></strong> → <strong><?= h((string)($program['tamat'] ?? '')) ?></strong></div>
    </div>
    <div style="text-align:right">
      <div style="display:flex; justify-content:flex-end; gap:8px; flex-wrap:wrap;">
        <a class="btn btn-outline-primary btn-sm" target="_blank" href="<?= h(url('operasi/program_report', ['id'=>$id])) ?>">Cetak / PDF</a>
      </div>

      <div style="height:8px"></div>

      <?php if ($implikasi === 'Ada'): ?>
        <div class="muted">Ringkasan Bajet (Mock)</div>
        <div class="h2" style="margin:0"><?= h(money((float)($tot['available'] ?? 0))) ?> <span class="muted" style="font-size:14px;">(aktif)</span></div>
        <div class="muted" style="margin-top:4px;">Bajet Mohon: <?= h(money((float)($tot['bajet'] ?? 0))) ?></div>
        <div class="muted" style="margin-top:4px;">Komitmen PR: <?= h(money((float)($tot['komitmen'] ?? 0))) ?> • Belanja: <?= h(money((float)($tot['belanja'] ?? 0))) ?></div>
        <div style="margin-top:6px;"><span class="badge <?= ((float)($tot['baki'] ?? 0) < 0) ? 'danger' : 'ok' ?>">Baki: <?= h(money((float)($tot['baki'] ?? 0))) ?></span></div>
        <div style="margin-top:6px;">Kebenaran Belanja: <span class="badge <?= h(operasi_kebenaran_badge_class(($kbStatus ?? ''))) ?>"><?= h(operasi_kebenaran_label(($kbStatus ?? ''))) ?></span></div>
      <?php else: ?>
        <div class="muted">Implikasi Kewangan</div>
        <div class="h2" style="margin:0">Tiada</div>
        <div class="muted" style="margin-top:4px;">Tiada bajet/perolehan/transaksi untuk program ini.</div>
      <?php endif; ?>
    </div>
  </div>

  <div class="hr"></div>

  <div style="display:flex; gap:8px; flex-wrap:wrap;">
    <?php foreach ($steps as $s): ?>
      <span class="badge <?= $s['done'] ? 'ok' : 'info' ?>"><?= h((string)$s['label']) ?></span>
    <?php endforeach; ?>
  </div>

  <div style="height:12px"></div>

  <div class="grid cols-2">
    <div>
      <div class="muted">Jenis</div>
      <div><strong><?= h((string)($program['jenis'] ?? '-')) ?></strong></div>
      <div style="height:10px"></div>
      <div class="muted">Tajuk</div>
      <div><?= h((string)($program['tajuk'] ?? '-')) ?></div>
      <div style="height:10px"></div>
      <div class="muted">Fungsi</div>
      <div><?= h($fungsi !== '' ? $fungsi : '-') ?></div>
      <div style="height:10px"></div>
      <div class="muted">Implikasi Kewangan</div>
      <div><?= $implikasi === 'Ada' ? '<span class="badge warn">Ada</span>' : '<span class="badge">Tiada</span>' ?></div>
      <div style="height:10px"></div>
      <div class="muted">Jangkaan Hasil (Opsyenal)</div>
      <div><strong><?= h(money((float)($program['jangkaan_hasil'] ?? 0))) ?></strong></div>
      <div style="height:10px"></div>
      <div class="muted">Catatan</div>
      <div><?= h((string)($program['catatan'] ?? '-')) ?></div>
    </div>
    <div>
      <div class="muted">Dimensi</div>
      <div style="display:flex; gap:6px; flex-wrap:wrap;">
        <span class="badge">KW: <?= h((string)($dim['kw'] ?? '-')) ?></span>
        <span class="badge">Jab: <?= h((string)($dim['jabatan'] ?? '-')) ?></span>
        <span class="badge">Projek: <?= h((string)($dim['projek'] ?? '-')) ?></span>
        <span class="badge">Lokasi: <?= h((string)($dim['lokasi'] ?? '-')) ?></span>
      </div>
      <div style="height:10px"></div>
      <div class="muted">Integrasi</div>
      <?php if ($implikasi === 'Ada'): ?>
        <div class="small-note">Perolehan & Buku Tunai yang dipautkan kepada program akan mempengaruhi komitmen/belanja (mock).</div>
        <div style="margin-top:8px; display:flex; gap:8px; flex-wrap:wrap;">
          <?php if ($perolehanEnabled): ?>
            <a class="btn btn-sm" href="<?= h(url('procurement/worklist', ['program'=>$id])) ?>">Tambah PR di bawah Program</a>
            <a class="btn btn-sm" href="<?= h(url('procurement/iklan', ['program'=>$id])) ?>">Iklan (Program)</a>
            <a class="btn btn-sm" href="<?= h(url('procurement/pembida', ['program'=>$id])) ?>">Pembida (Program)</a>
            <a class="btn btn-sm" href="<?= h(url('procurement/anugerah', ['program'=>$id])) ?>">Anugerah (Program)</a>
          <?php else: ?>
            <span class="badge warn">Perolehan terkunci</span>
            <?php if (!$budgetReady): ?>
              <span class="small-note">Layak selepas program <strong>Dipost</strong> & semua item bajet/hasil disahkan.</span>
            <?php elseif (!$kbApproved): ?>
              <span class="small-note">Sila mohon/lulus <a href="<?= h(url('operasi/kebenaran_belanja', ['dept'=>$dept])) ?>">Kebenaran Belanja</a> dahulu.</span>
            <?php endif; ?>
          <?php endif; ?>
          <?php if ($transaksiEnabled): ?>
      <a class="btn btn-sm" href="<?= h(url('operasi/program_view', ['id'=>$id, 'tab'=>'transaksi'])) ?>">Buku Tunai</a>
      <?php else: ?>
      <span class="btn btn-sm is-disabled" title="Transaksi terkunci sehingga Anugerah dipost.">Buku Tunai</span>
      <?php endif; ?>
          <a class="btn btn-sm" href="<?= h(url('operasi/program_report', ['id'=>$id])) ?>">Laporan</a>
        </div>
      <?php else: ?>
        <div class="small-note">Tiada integrasi kewangan kerana <strong>Implikasi: Tiada</strong>.</div>
        <div style="margin-top:8px;">
          <a class="btn btn-sm" href="<?= h(url('operasi/program_report', ['id'=>$id])) ?>">Laporan</a>
        </div>
      <?php endif; ?>
    </div>
  </div>

</div>

<div style="height:12px"></div>

<div class="tabs">
  <?php if ($implikasi === 'Ada'): ?>
    <?= tab_link($id, 'bajet', 'Bajet', $tab==='bajet'); ?>

    <?php if ($perolehanEnabled): ?>
      <?= tab_link($id, 'perolehan', 'Perolehan', $tab==='perolehan'); ?>
    <?php else: ?>
      <a class="tab is-disabled" href="<?= h(url('operasi/program_view', ['id'=>$id, 'tab'=>'kebenaran'])) ?>" title="Perolehan dibuka selepas Program Dipost + Kebenaran Belanja Diluluskan.">Perolehan</a>
    <?php endif; ?>

    <?= tab_link($id, 'kebenaran', 'Kebenaran Belanja', $tab==='kebenaran'); ?>

    <?php if ($transaksiEnabled): ?>
      <?= tab_link($id, 'transaksi', 'Transaksi', $tab==='transaksi'); ?>
    <?php else: ?>
      <?php $txTarget = $perolehanEnabled ? 'perolehan' : 'kebenaran'; ?>
      <a class="tab is-disabled" href="<?= h(url('operasi/program_view', ['id'=>$id, 'tab'=>$txTarget])) ?>" title="Transaksi dibuka selepas Anugerah Dipost.">Transaksi</a>
    <?php endif; ?>

  <?php endif; ?>
  <?= tab_link($id, 'laporan', 'Laporan', $tab==='laporan'); ?>
</div>

<?php if ($tab === 'bajet'): ?>
  <div class="card" style="margin-top:12px;">
    <div class="card-header">
      <div><strong>Bajet & Hasil Program</strong></div>
      <div class="muted">Bajet (belanja) + hasil (jangkaan) untuk program ini.</div>
    </div>
    <div class="card-body">
      <div class="grid cols-2" style="align-items:start; gap:16px;">

        <!-- Kolum 1: BAJET (BELANJA) -->
        <div>
          <div style="display:flex; justify-content:space-between; align-items:flex-end; gap:10px; flex-wrap:wrap;">
            <div>
              <div class="h2" style="margin:0">Bajet (Belanja)</div>
              <div class="muted">Jumlah bajet mohon: <strong><?= h(money((float)$budgetTotal)) ?></strong></div>
            </div>
          </div>

          <div style="height:10px"></div>

          <?php if (in_array($status, ['Draf','Ditolak'], true) && can_do('create')): ?>
            <form method="post" action="<?= h(url('action')) ?>" class="stack" style="max-width:720px;">
              <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
              <input type="hidden" name="action" value="operasi_program_add_line">
              <input type="hidden" name="id" value="<?= h($id) ?>">

              <div class="grid cols-2">
                <div>
                  <label>Kod Belanja</label>
                  <select class="select" name="kod_belanja" style="width:100%" required>
                    <option value="">— Pilih —</option>
                    <?php foreach (master_list_ref('kod_belanja') as $r): ?>
                      <option value="<?= h($r['kod']) ?>"><?= h($r['kod'].' — '.$r['nama']) ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div>
                  <label>Jumlah (RM)</label>
                  <input type="number" name="jumlah" step="0.01" min="0" placeholder="0.00" required>
                </div>
              </div>

              <div>
                <label>Perihal (Opsyenal)</label>
                <input type="text" name="perihal" placeholder="Jika kosong, akan auto dari Kod Belanja">
              </div>

              <div style="display:flex; gap:8px; flex-wrap:wrap;">
                <button class="btn btn-primary btn-sm" type="submit">Tambah Item Bajet</button>
                <a class="btn btn-sm" href="<?= h(url('operasi/program_view', ['id'=>$id,'tab'=>'bajet'])) ?>">Reset</a>
              </div>
            </form>
            <div class="hr"></div>
          <?php else: ?>
            <div class="alert info">Bajet belanja tidak boleh diubah pada status semasa (<strong><?= h($status) ?></strong>).</div>
          <?php endif; ?>

          <?php
            table_toolbar([
              'table_id' => 'tbl-bajet-belanja',
              'filters' => [
                ['label' => 'Kod Belanja', 'column' => 1],
              ],
            ]);
          ?>
          <div class="table-wrap">
            <table id="tbl-bajet-belanja" class="table">
              <thead>
                <tr>
                  <th>#</th>
                  <th>Kod Belanja</th>
                  <th>Perihal</th>
                  <th style="text-align:right;">Jumlah (RM)</th>
                  <th>Status Item</th>
                  <th style="width:130px;">Tindakan</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach (($program['bajet_lines'] ?? []) as $ln): ?>
                  <?php
                    $approved = !empty($ln['approved']);
                    $canApproveLine = ($status === 'Untuk Semakan' && $role === 'Penyemak' && user_can_access_dept($dept) && !$approved);
                  ?>
                  <tr>
                    <td><?= h((string)($ln['id'] ?? '')) ?></td>
                    <td><?= h((string)($ln['kod_belanja'] ?? '')) ?></td>
                    <td><?= h((string)($ln['perihal'] ?? '')) ?></td>
                    <td style="text-align:right;"><?= h(money((float)($ln['jumlah'] ?? 0))) ?></td>
                    <td>
                      <?php if ($approved): ?>
                        <span class="badge ok">Disahkan</span>
                        <div class="small-note">oleh <?= h((string)($ln['approved_by'] ?? '-')) ?><br><?= h((string)($ln['approved_at'] ?? '')) ?></div>
                      <?php else: ?>
                        <span class="badge">Belum</span>
                      <?php endif; ?>
                    </td>
                    <td>
                      <?php if ($canApproveLine): ?>
                        <form method="post" action="<?= h(url('action')) ?>" style="display:inline;">
                          <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
                          <input type="hidden" name="action" value="operasi_program_approve_line">
                          <input type="hidden" name="id" value="<?= h($id) ?>">
                          <input type="hidden" name="line_id" value="<?= h((string)($ln['id'] ?? '')) ?>">
                          <button class="btn btn-sm btn-primary" type="submit">Sahkan</button>
                        </form>
                      <?php else: ?>
                        <span class="muted">—</span>
                      <?php endif; ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>

        <!-- Kolum 2: HASIL (JANGKAAN) -->
        <div>
          <div style="display:flex; justify-content:space-between; align-items:flex-end; gap:10px; flex-wrap:wrap;">
            <div>
              <div class="h2" style="margin:0">Hasil (Jangkaan)</div>
              <div class="muted">Jangkaan hasil (manual): <strong><?= h(money((float)($program['jangkaan_hasil'] ?? 0))) ?></strong></div>
              <div class="muted" style="margin-top:4px;">Jumlah item hasil: <strong><?= h(money((float)$hasilItemsTotal)) ?></strong></div>
            </div>
            <?php if (in_array($status, ['Draf','Ditolak'], true) && can_do('create')): ?>
              <form method="post" action="<?= h(url('action')) ?>" style="display:flex; gap:8px; justify-content:flex-end; flex-wrap:wrap;">
                <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
                <input type="hidden" name="action" value="operasi_program_update_jangkaan">
                <input type="hidden" name="id" value="<?= h($id) ?>">
                <input type="number" name="jangkaan_hasil" step="0.01" min="0" placeholder="0.00" value="<?= h((string)((float)($program['jangkaan_hasil'] ?? 0))) ?>" style="max-width:180px;">
                <button class="btn btn-sm btn-primary" type="submit">Simpan</button>
              </form>
            <?php endif; ?>
          </div>

          <div class="hr"></div>

          <?php if (in_array($status, ['Draf','Ditolak'], true) && can_do('create')): ?>
            <form method="post" action="<?= h(url('action')) ?>" class="stack" style="max-width:720px;">
              <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
              <input type="hidden" name="action" value="operasi_program_add_hasil_line">
              <input type="hidden" name="id" value="<?= h($id) ?>">

              <div class="grid cols-2">
                <div>
                  <label>Kod Hasil</label>
                  <select class="select" name="kod_hasil" style="width:100%" required>
                    <option value="">— Pilih —</option>
                    <?php foreach (master_list_ref('kod_hasil') as $r): ?>
                      <option value="<?= h($r['kod']) ?>"><?= h($r['kod'].' — '.$r['nama']) ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div>
                  <label>Jumlah (RM)</label>
                  <input type="number" name="jumlah" step="0.01" min="0" placeholder="0.00" required>
                </div>
              </div>

              <div>
                <label>Perihal (Opsyenal)</label>
                <input type="text" name="perihal" placeholder="Jika kosong, akan auto dari Kod Hasil">
              </div>

              <div style="display:flex; gap:8px; flex-wrap:wrap;">
                <button class="btn btn-primary btn-sm" type="submit">Tambah Item Hasil</button>
                <a class="btn btn-sm" href="<?= h(url('operasi/program_view', ['id'=>$id,'tab'=>'bajet'])) ?>">Reset</a>
              </div>
            </form>
            <div class="hr"></div>
          <?php else: ?>
            <div class="alert info">Hasil tidak boleh diubah pada status semasa (<strong><?= h($status) ?></strong>).</div>
          <?php endif; ?>

          <?php
            table_toolbar([
              'table_id' => 'tbl-bajet-hasil',
              'filters' => [
                ['label' => 'Kod Hasil', 'column' => 1],
              ],
            ]);
          ?>
          <div class="table-wrap">
            <table id="tbl-bajet-hasil" class="table">
              <thead>
                <tr>
                  <th>#</th>
                  <th>Kod Hasil</th>
                  <th>Perihal</th>
                  <th style="text-align:right;">Jumlah (RM)</th>
                  <th>Status Item</th>
                  <th style="width:130px;">Tindakan</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach (($program['hasil_lines'] ?? []) as $ln): ?>
                  <?php
                    $approved = !empty($ln['approved']);
                    $canApproveLine = ($status === 'Untuk Semakan' && $role === 'Penyemak' && user_can_access_dept($dept) && !$approved);
                  ?>
                  <tr>
                    <td><?= h((string)($ln['id'] ?? '')) ?></td>
                    <td><?= h((string)($ln['kod_hasil'] ?? '')) ?></td>
                    <td><?= h((string)($ln['perihal'] ?? '')) ?></td>
                    <td style="text-align:right;"><?= h(money((float)($ln['jumlah'] ?? 0))) ?></td>
                    <td>
                      <?php if ($approved): ?>
                        <span class="badge ok">Disahkan</span>
                        <div class="small-note">oleh <?= h((string)($ln['approved_by'] ?? '-')) ?><br><?= h((string)($ln['approved_at'] ?? '')) ?></div>
                      <?php else: ?>
                        <span class="badge">Belum</span>
                      <?php endif; ?>
                    </td>
                    <td>
                      <?php if ($canApproveLine): ?>
                        <form method="post" action="<?= h(url('action')) ?>" style="display:inline;">
                          <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
                          <input type="hidden" name="action" value="operasi_program_approve_hasil_line">
                          <input type="hidden" name="id" value="<?= h($id) ?>">
                          <input type="hidden" name="line_id" value="<?= h((string)($ln['id'] ?? '')) ?>">
                          <button class="btn btn-sm btn-primary" type="submit">Sahkan</button>
                        </form>
                      <?php else: ?>
                        <span class="muted">—</span>
                      <?php endif; ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>

      </div>

      <div class="hr"></div>

      <div>
        <div class="h2">Tindakan Workflow</div>
        <div class="muted">Paparan tindakan mengikut peranan & status.</div>
        <div style="height:10px"></div>

        <div style="display:flex; gap:10px; flex-wrap:wrap; align-items:flex-start;">
          <?php if ($status === 'Draf' && $role === 'Penyedia' && user_can_access_dept($dept)): ?>
            <form method="post" action="<?= h(url('action')) ?>">
              <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
              <input type="hidden" name="action" value="operasi_program_submit_review">
              <input type="hidden" name="id" value="<?= h($id) ?>">
              <button class="btn btn-primary btn-sm" type="submit" <?= $canSubmitReview ? '' : 'disabled' ?>>Hantar untuk Semakan</button>
            </form>
            <?php if (!$canSubmitReview): ?>
              <div class="small-note">* Untuk <strong>Implikasi: Ada</strong>, sila tambah sekurang-kurangnya 1 item bajet (belanja) sebelum hantar semakan.</div>
            <?php endif; ?>
          <?php endif; ?>

          <?php if ($status === 'Untuk Semakan' && $role === 'Penyemak' && user_can_access_dept($dept)): ?>
            <form method="post" action="<?= h(url('action')) ?>">
              <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
              <input type="hidden" name="action" value="operasi_program_submit_approval">
              <input type="hidden" name="id" value="<?= h($id) ?>">
              <button class="btn btn-primary btn-sm" type="submit" <?= ($implikasi === 'Ada' && !$allLinesApproved) ? 'disabled' : '' ?>>Sahkan & Hantar Pelulus</button>
            </form>
            <?php if ($implikasi === 'Ada' && !$allLinesApproved): ?>
              <div class="small-note">* Sila <strong>sahkan semua item bajet & hasil</strong> (per item/line) sebelum hantar kepada pelulus.</div>
            <?php endif; ?>
          <?php endif; ?>

          <?php if ($status === 'Untuk Kelulusan' && $role === 'Pelulus'): ?>
            <form method="post" action="<?= h(url('action')) ?>">
              <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
              <input type="hidden" name="action" value="operasi_program_approve">
              <input type="hidden" name="id" value="<?= h($id) ?>">
              <button class="btn btn-primary btn-sm" type="submit">Lulus</button>
            </form>
          <?php endif; ?>

          <?php if ($status === 'Diluluskan' && $role === 'Pegawai Pos'): ?>
            <form method="post" action="<?= h(url('action')) ?>">
              <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
              <input type="hidden" name="action" value="operasi_program_post">
              <input type="hidden" name="id" value="<?= h($id) ?>">
              <button class="btn btn-primary btn-sm" type="submit">Pos (Aktifkan Bajet)</button>
            </form>
          <?php endif; ?>

          <?php if ($status === 'Ditolak' && $role === 'Penyedia' && user_can_access_dept($dept)): ?>
            <form method="post" action="<?= h(url('action')) ?>">
              <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
              <input type="hidden" name="action" value="operasi_program_reopen">
              <input type="hidden" name="id" value="<?= h($id) ?>">
              <button class="btn btn-sm" type="submit">Buka Semula (Kembali ke Draf)</button>
            </form>
          <?php endif; ?>

          <?php
            $allowReject = false;
            if ($role === 'Admin Sistem') $allowReject = true;
            if ($status === 'Untuk Semakan' && $role === 'Penyemak' && user_can_access_dept($dept)) $allowReject = true;
            if ($status === 'Untuk Kelulusan' && $role === 'Pelulus') $allowReject = true;
          ?>
          <?php if ($allowReject): ?>
            <form method="post" action="<?= h(url('action')) ?>" class="stack" style="min-width:280px;">
              <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
              <input type="hidden" name="action" value="operasi_program_reject">
              <input type="hidden" name="id" value="<?= h($id) ?>">
              <label>Sebab Tolak</label>
              <input type="text" name="sebab" placeholder="Ringkas (wajib)" required>
              <button class="btn btn-danger btn-sm" type="submit">Tolak</button>
            </form>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
<?php endif; ?>


<?php if ($tab === 'kebenaran'): ?>
  <div class="card" style="margin-top:12px;">
    <div class="card-header">
      <div><strong>Kebenaran Belanja</strong></div>
      <div class="muted">Langkah pra-perolehan sebelum PR/Iklan/Pembida/Anugerah.</div>
    </div>
    <div class="card-body">

      <?php if (!$budgetReady): ?>
        <div class="alert info">
          Program <strong>belum layak</strong> untuk mohon kebenaran belanja. Pastikan program <strong>Dipost</strong> dan semua item bajet/hasil telah disahkan.
        </div>
      <?php else: ?>
        <div class="grid cols-2" style="align-items:start; gap:14px;">
          <div class="kpi-card card-pad">
            <div class="kpi-title">Status Kebenaran Belanja</div>
            <div class="kpi-value" style="margin-top:6px;"><span class="badge <?= h(operasi_kebenaran_badge_class(($kbStatus ?? ''))) ?>"><?= h(operasi_kebenaran_label(($kbStatus ?? ''))) ?></span></div>
            <div class="kpi-sub" style="margin-top:6px;">Kelulusan: <strong><?= h((string)($program['kb_oleh'] ?? '-')) ?></strong></div>
            <div class="kpi-sub" style="margin-top:2px;">Catatan: <span class="muted"><?= h((string)($program['kb_catatan'] ?? '')) ?></span></div>
          </div>

          <div class="card" style="margin:0;">
            <div class="card-header"><strong>Tindakan</strong></div>
            <div class="card-body">

              <div style="display:flex; gap:8px; flex-wrap:wrap;">
                <a class="btn btn-sm" href="<?= h(url('operasi/kebenaran_view', ['id'=>$id])) ?>">Lihat Permohonan</a>
                <a class="btn btn-sm" href="<?= h(url('operasi/kebenaran_belanja', ['dept'=>$dept])) ?>">Senarai (Bahagian)</a>
              </div>

              <div class="hr"></div>

              <?php if (can_do('review') && in_array(($kbStatus ?? ''), ['Belum Dimohon','Ditolak'], true)): ?>
                <form method="post" action="<?= h(url('action')) ?>" style="display:flex; gap:8px; flex-wrap:wrap; align-items:center;">
                  <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
                  <input type="hidden" name="action" value="operasi_kb_submit">
                  <input type="hidden" name="id" value="<?= h($id) ?>">
                  <button class="btn btn-primary btn-sm" type="submit">Hantar Permohonan KB</button>
                  <span class="small-note">(Penyemak • Bahagian)</span>
                </form>
              <?php elseif (($kbStatus ?? '') === 'Untuk Kelulusan'): ?>
                <div class="small-note">Permohonan telah dihantar. Menunggu kelulusan Majlis.</div>
              <?php elseif (($kbStatus ?? '') === 'Diluluskan'): ?>
                <div class="alert ok">Kebenaran belanja diluluskan. Tab <strong>Perolehan</strong> kini dibuka.</div>
              <?php endif; ?>

            </div>
          </div>
        </div>
      <?php endif; ?>

    </div>
  </div>
<?php endif; ?>

<?php if ($tab === 'perolehan'): ?>
  <div class="card" style="margin-top:12px;">
    <div class="card-header">
      <div><strong>Perolehan di bawah Program</strong></div>
      <div class="muted">PR yang dipautkan akan masuk komitmen bajet (mock).</div>
    </div>
    <div class="card-body">
      <div style="display:flex; gap:8px; flex-wrap:wrap; margin-bottom:10px;">
        <a class="btn btn-primary btn-sm" href="<?= h(url('procurement/worklist', ['program'=>$id])) ?>">Tambah PR</a>
        <a class="btn btn-sm" href="<?= h(url('procurement/iklan', ['program'=>$id])) ?>">Iklan</a>
        <a class="btn btn-sm" href="<?= h(url('procurement/pembida', ['program'=>$id])) ?>">Pembida</a>
        <a class="btn btn-sm" href="<?= h(url('procurement/anugerah', ['program'=>$id])) ?>">Anugerah</a>
        <a class="btn btn-sm" href="<?= h(url('procurement/worklist')) ?>">Senarai PR (Semua)</a>
      </div>

      <div class="grid cols-4" style="margin-bottom:10px;">
        <div class="card" style="margin:0"><div class="card-body"><div class="muted">PR</div><div class="kpi"><?= (int)count($prs) ?></div></div></div>
        <div class="card" style="margin:0"><div class="card-body"><div class="muted">Iklan</div><div class="kpi"><?= (int)count($adverts) ?></div></div></div>
        <div class="card" style="margin:0"><div class="card-body"><div class="muted">Pembida</div><div class="kpi"><?= (int)count($bidders) ?></div></div></div>
        <div class="card" style="margin:0"><div class="card-body"><div class="muted">Anugerah</div><div class="kpi"><?= (int)count($awards) ?></div></div></div>
      </div>

      <?php
        table_toolbar([
          'table_id' => 'tbl-pr',
          'filters' => [
            ['label' => 'Status', 'column' => 5, 'type' => 'select', 'options' => ['', 'Draf','Untuk Semakan','Untuk Kelulusan','Diluluskan','Dipost','Ditolak']],
          ],
        ]);
      ?>

      <div class="table-wrap">
        <table id="tbl-pr" class="table">
          <thead>
            <tr>
              <th>ID PR</th>
              <th>Tarikh</th>
              <th>Jenis Perolehan</th>
              <th>Perihal</th>
              <th style="text-align:right;">Jumlah (RM)</th>
              <th>Status</th>
              <th style="width:110px;">Tindakan</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($prs as $pr): ?>
              <?php $st = (string)($pr['status'] ?? ''); ?>
              <tr>
                <td><strong><?= h((string)($pr['id'] ?? '')) ?></strong></td>
                <td><?= h((string)($pr['tarikh'] ?? '')) ?></td>
                <td><?= h((string)($pr['jenis_perolehan'] ?? '—')) ?></td>
                <td><?= h((string)($pr['perihal'] ?? '')) ?></td>
                <td style="text-align:right;"><?= h(money((float)($pr['jumlah'] ?? 0))) ?></td>
                <td>
                  <span class="badge <?= h(workflow_badge_class($st)) ?>"><?= h(workflow_label($st)) ?></span>
                  <?php $bc = $pr['budget_check'] ?? null; if (is_array($bc) && !empty($bc['flag'])): ?>
                    <span class="badge danger">Over Bajet</span>
                  <?php endif; ?>
                </td>
                <td><a class="btn btn-sm" href="<?= h(url('procurement/view', ['id'=>(string)($pr['id'] ?? '')])) ?>">Lihat</a></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <div class="hr"></div>

      <?php table_toolbar([
        'table_id' => 'tbl-iklan',
        'filters' => [
          ['label' => 'Jenis', 'column' => 3],
        ],
      ]); ?>
      <div class="table-wrap">
        <table id="tbl-iklan" class="table">
          <thead>
            <tr>
              <th>ID Iklan</th>
              <th>PR</th>
              <th>Tajuk</th>
              <th>Jenis Perolehan</th>
              <th>Status</th>
              <th style="width:110px;">Tindakan</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($adverts as $a): ?>
              <?php $stA = (string)($a['status'] ?? ''); ?>
              <tr>
                <td><strong><?= h((string)($a['id'] ?? '')) ?></strong></td>
                <td><?= h((string)($a['pr_id'] ?? '')) ?></td>
                <td><?= h((string)($a['tajuk'] ?? '')) ?></td>
                <td><?= h((string)($a['jenis'] ?? '')) ?></td>
                <td><span class="badge <?= h(workflow_badge_class($stA)) ?>"><?= h(workflow_label($stA)) ?></span></td>
                <td><a class="btn btn-sm" href="<?= h(url('procurement/iklan_view', ['id'=>(string)($a['id'] ?? '')])) ?>">Lihat</a></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <div class="hr"></div>

      <?php table_toolbar([
        'table_id' => 'tbl-bid',
        'filters' => [
          ['label' => 'Shortlist', 'column' => 4, 'type' => 'select', 'options' => ['', 'Ya', 'Tidak']],
        ],
      ]); ?>
      <div class="table-wrap">
        <table id="tbl-bid" class="table">
          <thead>
            <tr>
              <th>ID Pembida</th>
              <th>Iklan</th>
              <th>Pembekal</th>
              <th style="text-align:right;">Amaun (RM)</th>
              <th>Shortlist</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($bidders as $b): ?>
              <tr>
                <td><?= h((string)($b['id'] ?? '')) ?></td>
                <td><?= h((string)($b['advert_id'] ?? '')) ?></td>
                <td><?= h((string)($b['supplier_id'] ?? '')) ?></td>
                <td style="text-align:right;"><?= h(money((float)($b['amaun'] ?? 0))) ?></td>
                <td><?= !empty($b['shortlisted']) ? '<span class="badge success">Ya</span>' : '<span class="badge">Tidak</span>' ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <div class="hr"></div>

      <?php table_toolbar([
        'table_id' => 'tbl-awd',
        'filters' => [
          ['label' => 'Status', 'column' => 5, 'type' => 'select', 'options' => ['', 'Draf','Untuk Semakan','Untuk Kelulusan','Diluluskan','Dipost','Ditolak']],
        ],
      ]); ?>
      <div class="table-wrap">
        <table id="tbl-awd" class="table">
          <thead>
            <tr>
              <th>ID Anugerah</th>
              <th>Iklan</th>
              <th>Pemenang</th>
              <th style="text-align:right;">Amaun (RM)</th>
              <th>Tarikh</th>
              <th>Status</th>
              <th style="width:110px;">Tindakan</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($awards as $aw): ?>
              <?php $stW = (string)($aw['status'] ?? ''); ?>
              <tr>
                <td><strong><?= h((string)($aw['id'] ?? '')) ?></strong></td>
                <td><?= h((string)($aw['advert_id'] ?? '')) ?></td>
                <td><?= h((string)($aw['supplier_id'] ?? '')) ?></td>
                <td style="text-align:right;"><?= h(money((float)($aw['amaun'] ?? 0))) ?></td>
                <td><?= h((string)($aw['tarikh'] ?? '')) ?></td>
                <td><span class="badge <?= h(workflow_badge_class($stW)) ?>"><?= h(workflow_label($stW)) ?></span></td>
                <td><a class="btn btn-sm" href="<?= h(url('procurement/anugerah_view', ['id'=>(string)($aw['id'] ?? '')])) ?>">Lihat</a></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
<?php endif; ?>

<?php if ($tab === 'transaksi'): ?>
  <div class="card" style="margin-top:12px;">
    <div class="card-header">
      <div><strong>Transaksi Program</strong></div>
      <div class="muted">Paparan resit/pembayaran yang dipautkan kepada program (mock).</div>
    </div>
    <div class="card-body">
      <div class="alert info" style="margin-bottom:10px;">
        Untuk demo: anda boleh tambah transaksi dari Buku Tunai dengan mengisi <strong>program_id</strong> (atau guna butang di bawah). Posting transaksi masih melalui peranan <strong>Pelulus</strong> (majlis-wide).
      </div>

      <div class="grid cols-2" style="margin-bottom:12px;">
        <div class="card" style="margin:0;">
          <div class="card-header"><strong>Tambah Resit (Draf)</strong></div>
          <div class="card-body">
            <form method="post" action="<?= h(url('action')) ?>" class="stack">
              <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
              <input type="hidden" name="action" value="cash_add_receipt">
              <input type="hidden" name="program_id" value="<?= h($id) ?>">
              <input type="hidden" name="return_to" value="<?= h(url('operasi/program_view', ['id'=>$id,'tab'=>'transaksi'])) ?>">
              <label>Tarikh</label>
              <input type="date" name="tarikh" value="<?= h(system_date()) ?>">
              <label>Pembayar</label>
              <input type="text" name="pembayar" placeholder="Nama" required>
              <label>Kaedah</label>
              <select class="select" name="kaedah" style="width:100%">
                <option>EFT</option><option>Tunai</option><option>Cek</option>
              </select>
              <label>Jumlah (RM)</label>
              <input type="number" step="0.01" min="0" name="jumlah" required>
              <button class="btn btn-primary btn-sm" type="submit">Simpan Resit</button>
            </form>
          </div>
        </div>

        <div class="card" style="margin:0;">
          <div class="card-header"><strong>Tambah Pembayaran (Draf)</strong></div>
          <div class="card-body">
            <form method="post" action="<?= h(url('action')) ?>" class="stack">
              <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
              <input type="hidden" name="action" value="cash_add_payment">
              <input type="hidden" name="program_id" value="<?= h($id) ?>">
              <input type="hidden" name="return_to" value="<?= h(url('operasi/program_view', ['id'=>$id,'tab'=>'transaksi'])) ?>">
              <label>Tarikh</label>
              <input type="date" name="tarikh" value="<?= h(system_date()) ?>">
              <label>Pembekal</label>
              <input type="text" name="pembekal" placeholder="Nama" required>
              <label>Kaedah</label>
              <select class="select" name="kaedah" style="width:100%">
                <option>EFT</option><option>Tunai</option><option>Cek</option>
              </select>
              <label>Jumlah (RM)</label>
              <input type="number" step="0.01" min="0" name="jumlah" required>
              <button class="btn btn-primary btn-sm" type="submit">Simpan Pembayaran</button>
            </form>
          </div>
        </div>
      </div>

      <?php
        table_toolbar([
          'table_id' => 'tbl-tx',
          'filters' => [
            ['label' => 'Jenis', 'column' => 2, 'type' => 'select', 'options' => ['', 'Resit','Pembayaran']],
            ['label' => 'Status', 'column' => 5, 'type' => 'select', 'options' => ['', 'Draf','Dipost']],
          ],
        ]);
      ?>
      <div class="table-wrap">
        <table id="tbl-tx" class="table">
          <thead>
            <tr>
              <th>ID</th>
              <th>Tarikh</th>
              <th>Jenis</th>
              <th>Pihak</th>
              <th style="text-align:right;">Jumlah (RM)</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($txs as $tx): ?>
              <tr>
                <td><strong><?= h((string)($tx['id'] ?? '')) ?></strong></td>
                <td><?= h((string)($tx['tarikh'] ?? '')) ?></td>
                <td><?= h((string)($tx['jenis'] ?? '')) ?></td>
                <td><?= h((string)($tx['pembayar'] ?? '')) ?></td>
                <td style="text-align:right;"><?= h(money((float)($tx['jumlah'] ?? 0))) ?></td>
                <td><span class="badge <?= h(workflow_badge_class((string)($tx['status'] ?? ''))) ?>"><?= h(workflow_label((string)($tx['status'] ?? ''))) ?></span></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <div style="margin-top:10px;">
        <a class="btn btn-sm" href="<?= h(url('cash/worklist', ['program_id'=>$id])) ?>">Buka Buku Tunai</a>
      </div>
    </div>
  </div>
<?php endif; ?>

<?php if ($tab === 'laporan'): ?>
  <div class="card" style="margin-top:12px;">
    <div class="card-header">
      <div><strong>Laporan Program</strong></div>
      <div class="muted">Ringkasan bajet + PR + transaksi (mock).</div>
    </div>
    <div class="card-body">
      <div style="display:flex; gap:8px; flex-wrap:wrap;">
        <a class="btn btn-primary btn-sm" href="<?= h(url('operasi/program_report', ['id'=>$id])) ?>">Buka Laporan (Print)</a>
        <a class="btn btn-sm" href="<?= h(url('operasi/program_view', ['id'=>$id, 'tab'=>'bajet'])) ?>">Kembali</a>
      </div>
      <div class="hr"></div>
      <div class="muted">Tip: gunakan fungsi “Print” dari browser pada halaman laporan.</div>
    </div>
  </div>
<?php endif; ?>

<div style="height:12px"></div>

<div class="card">
  <div class="card-pad">
    <div class="h2">Audit Trail</div>
    <div class="muted">Jejak aktiviti program (mock, session-based).</div>
  </div>
  <div class="card-pad" style="padding-top:0;">
    <?php
      table_toolbar([
        'table_id' => 'tbl-trail',
        'filters' => [
          ['label' => 'Pengguna', 'column' => 1],
        ],
      ]);
    ?>
    <div class="table-wrap">
      <table id="tbl-trail" class="table">
        <thead>
          <tr>
            <th>Masa</th>
            <th>Pengguna</th>
            <th>Peristiwa</th>
            <th>Catatan</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach (array_reverse(($program['trail'] ?? [])) as $tr): ?>
            <tr>
              <td><?= h((string)($tr['masa'] ?? '')) ?></td>
              <td><?= h((string)($tr['pengguna'] ?? '')) ?></td>
              <td><?= h((string)($tr['peristiwa'] ?? '')) ?></td>
              <td><?= h((string)($tr['catatan'] ?? '')) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
