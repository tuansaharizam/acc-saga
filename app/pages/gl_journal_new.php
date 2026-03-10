<?php
ensure_module('gl');
$t = current_tenant();
$coa = $t['coa'] ?? [];

$kwList = dimensi_list('kw');
$jabList = dimensi_list('jabatan');
$prjList = dimensi_list('projek');
$lokList = dimensi_list('lokasi');
?>

<div class="tabs">
  <a class="tab" href="<?= h(url('kewangan')) ?>">← Kewangan</a>
  <a class="tab" href="<?= h(url('gl/worklist')) ?>">Senarai Kerja</a>
  <a class="tab" href="<?= h(url('gl/coa')) ?>">Carta Akaun</a>
  <a class="tab is-active" href="<?= h(url('gl/jurnal_baharu')) ?>">Jurnal</a>
  <span class="tab" title="Placeholder">Batch</span>
  <span class="tab" title="Placeholder">Tutup Tempoh</span>
  <span class="tab" title="Placeholder">Laporan</span>
</div>

<div class="card">
  <div class="card-pad">
    <div class="h2">Jurnal Baharu</div>
    <div class="muted">Mockup: simpan di sesi (tanpa MySQL). Workflow: Penyedia → Penyemak → Pelulus.</div>

    <div style="height:12px"></div>

    <form method="post" action="<?= h(url('gl/jurnal_baharu')) ?>">
      <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>" />
      <input type="hidden" name="action" value="add_journal" />

      <div class="form-row">
        <div class="col-3">
          <div class="label">Tarikh</div>
          <input class="input" type="date" name="tarikh" value="<?= h(date('Y-m-d')) ?>" />
        </div>
        <div class="col-3">
          <div class="label">Tempoh</div>
          <input class="input" type="month" name="tempoh" value="<?= h(date('Y-m')) ?>" />
        </div>
        <div class="col-6">
          <div class="label">Rujukan (opsyen)</div>
          <input class="input" name="rujukan" placeholder="Contoh: GL/ADJ/03/2026" />
        </div>
        <div class="col-12">
          <div class="label">Keterangan</div>
          <input class="input" name="keterangan" placeholder="Ringkasan transaksi…" />
        </div>
      </div>

      <div style="height:12px"></div>

      <div class="card card-pad" style="background:#fafafa; border:1px solid #e5e7eb;">
        <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:10px;">
          <div>
            <div class="h2" style="font-size:14px;">Dimensi (default)</div>
            <div class="muted">KW/Jabatan/Projek/Lokasi akan digunakan jika baris tidak diisi.</div>
          </div>
          <button class="btn btn-sm" type="button" id="applyDims">Terapkan ke semua baris</button>
        </div>

        <div style="height:8px"></div>

        <div class="form-row">
          <div class="col-3">
            <div class="label">KW</div>
            <select class="select" style="width:100%" name="dim_kw" id="dim_kw">
              <?php foreach ($kwList as $r): ?>
                <option value="<?= h($r['kod']) ?>"><?= h($r['kod'] . ' — ' . $r['nama']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-3">
            <div class="label">Jabatan</div>
            <select class="select" style="width:100%" name="dim_jabatan" id="dim_jabatan">
              <?php foreach ($jabList as $r): ?>
                <option value="<?= h($r['kod']) ?>"><?= h($r['kod'] . ' — ' . $r['nama']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-3">
            <div class="label">Projek</div>
            <select class="select" style="width:100%" name="dim_projek" id="dim_projek">
              <option value="">—</option>
              <?php foreach ($prjList as $r): ?>
                <option value="<?= h($r['kod']) ?>"><?= h($r['kod'] . ' — ' . $r['nama']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-3">
            <div class="label">Lokasi</div>
            <select class="select" style="width:100%" name="dim_lokasi" id="dim_lokasi">
              <?php foreach ($lokList as $r): ?>
                <option value="<?= h($r['kod']) ?>"><?= h($r['kod'] . ' — ' . $r['nama']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
      </div>

      <div style="height:12px"></div>

      <div class="table-wrap">
        <table class="table entry-grid" data-quick='[{"text":"+ Baris","action":"addRow"},{"text":"Padam baris kosong","action":"trimRows","class":"ghost"}]'>
          <thead>
            <tr>
              <th style="min-width:260px">Akaun</th>
              <th class="col-dim">KW</th>
              <th class="col-dim">Jabatan</th>
              <th class="col-dim">Projek</th>
              <th class="col-dim">Lokasi</th>
              <th style="width:140px">Debit</th>
              <th style="width:140px">Kredit</th>
            </tr>
          </thead>
          <tbody>
            <?php for ($i=0; $i<6; $i++): ?>
              <tr>
                <td>
                  <select class="select" style="width:100%" name="akaun[]">
                    <option value="">— pilih akaun —</option>
                    <?php foreach ($coa as $a): ?>
                      <option value="<?= h($a['kod']) ?>"><?= h($a['kod'] . ' — ' . $a['perihal']) ?></option>
                    <?php endforeach; ?>
                  </select>
                </td>
                <td class="col-dim">
                  <select class="select" style="width:100%" name="kw[]">
                    <option value="">— (default) —</option>
                    <?php foreach ($kwList as $r): ?>
                      <option value="<?= h($r['kod']) ?>"><?= h($r['kod']) ?></option>
                    <?php endforeach; ?>
                  </select>
                </td>
                <td class="col-dim">
                  <select class="select" style="width:100%" name="jabatan[]">
                    <option value="">— (default) —</option>
                    <?php foreach ($jabList as $r): ?>
                      <option value="<?= h($r['kod']) ?>"><?= h($r['kod']) ?></option>
                    <?php endforeach; ?>
                  </select>
                </td>
                <td class="col-dim">
                  <select class="select" style="width:100%" name="projek[]">
                    <option value="">—</option>
                    <?php foreach ($prjList as $r): ?>
                      <option value="<?= h($r['kod']) ?>"><?= h($r['kod']) ?></option>
                    <?php endforeach; ?>
                  </select>
                </td>
                <td class="col-dim">
                  <select class="select" style="width:100%" name="lokasi[]">
                    <option value="">— (default) —</option>
                    <?php foreach ($lokList as $r): ?>
                      <option value="<?= h($r['kod']) ?>"><?= h($r['kod']) ?></option>
                    <?php endforeach; ?>
                  </select>
                </td>
                <td><input class="input input-sm" name="debit[]" placeholder="0.00" /></td>
                <td><input class="input input-sm" name="kredit[]" placeholder="0.00" /></td>
              </tr>
            <?php endfor; ?>
          </tbody>
        </table>
      </div>

      <div class="actions-bar">
        <button class="btn btn-sm" type="submit" name="mode" value="draf">Simpan Draf</button>
        <button class="btn btn-primary btn-sm" type="submit" name="mode" value="hantar">Hantar untuk semakan</button>
      </div>

      <div class="small-note">Nota: validasi debit=kredit dibuat semasa simpan/hantar. Dimensi default akan digunakan jika baris tidak diisi.</div>
    </form>
  </div>
</div>

<script>
// UI kecil untuk apply dimensi default kepada semua baris (mock)
document.addEventListener('DOMContentLoaded', function () {
  var btn = document.getElementById('applyDims');
  if (!btn) return;

  btn.addEventListener('click', function () {
    var kw = document.getElementById('dim_kw').value;
    var jab = document.getElementById('dim_jabatan').value;
    var prj = document.getElementById('dim_projek').value;
    var lok = document.getElementById('dim_lokasi').value;

    document.querySelectorAll('select[name="kw[]"]').forEach(function (el) { el.value = kw; $(el).trigger('change.select2'); });
    document.querySelectorAll('select[name="jabatan[]"]').forEach(function (el) { el.value = jab; $(el).trigger('change.select2'); });
    document.querySelectorAll('select[name="projek[]"]').forEach(function (el) { el.value = prj; $(el).trigger('change.select2'); });
    document.querySelectorAll('select[name="lokasi[]"]').forEach(function (el) { el.value = lok; $(el).trigger('change.select2'); });
  });
});
</script>
