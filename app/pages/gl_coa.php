<?php
ensure_module('gl');
$t = current_tenant();
$rows = $t['coa'] ?? [];
?>

<div class="tabs">
  <a class="tab" href="<?= h(url('kewangan')) ?>">← Kewangan</a>
  <a class="tab" href="<?= h(url('gl/worklist')) ?>">Senarai Kerja</a>
  <a class="tab is-active" href="<?= h(url('gl/coa')) ?>">Carta Akaun</a>
  <a class="tab" href="<?= h(url('gl/jurnal_baharu')) ?>">Jurnal</a>
  <span class="tab" title="Placeholder">Batch</span>
  <span class="tab" title="Placeholder">Tutup Tempoh</span>
  <span class="tab" title="Placeholder">Laporan</span>
</div>

<div id="coaTop" style="position:relative; top:-90px;"></div>

<div class="grid cols-2">
  <div class="card">
    <div class="card-pad">
      <div class="h2">Tambah akaun (format SAGA)</div>
      <div class="muted">Segmen: Jenis Akaun (A/L/E/H/B) + Kelas + Sub Kelas + Siri (3 digit).</div>

      <div style="height:10px"></div>

      <form method="post" action="<?= h(url('gl/coa')) ?>">
        <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>" />
        <input type="hidden" name="action" value="add_coa" />

        <div class="form-row">
          <div class="col-3">
            <div class="label">Jenis Akaun</div>
            <select class="select" style="width:100%" name="jenis_kod" id="coa_jenis">
              <option value="A">A — Aset</option>
              <option value="L">L — Liabiliti</option>
              <option value="E">E — Ekuiti</option>
              <option value="H">H — Hasil</option>
              <option value="B">B — Belanja</option>
            </select>
          </div>
          <div class="col-3">
            <div class="label">Kelas</div>
            <input class="input" name="kelas" id="coa_kelas" placeholder="0-9" value="1" />
          </div>
          <div class="col-3">
            <div class="label">Sub Kelas</div>
            <input class="input" name="sub_kelas" id="coa_sub" placeholder="0-9" value="1" />
          </div>
          <div class="col-3">
            <div class="label">Siri</div>
            <input class="input" name="siri" id="coa_siri" placeholder="000-999" value="000" />
          </div>

          <div class="col-12">
            <div class="label">Kod Penuh (preview)</div>
            <input class="input" id="coa_preview" value="A11000" readonly />
          </div>

          <div class="col-12">
            <div class="label">Perihal</div>
            <input class="input" name="perihal" placeholder="Contoh: Cukai Taksiran" />
          </div>

          <div class="col-4">
            <div class="label">Status</div>
            <select class="select" style="width:100%" name="status">
              <option value="Aktif">Aktif</option>
              <option value="Tidak Aktif">Tidak Aktif</option>
            </select>
          </div>
          <div class="col-4">
            <div class="label">Kuat kuasa</div>
            <input class="input" type="date" name="kuat_kuasa" value="<?= h(date('Y-m-d')) ?>" />
          </div>
          <div class="col-4" style="display:flex; align-items:end; gap:10px;">
            <button class="btn btn-primary btn-sm" type="submit">Simpan</button>
            <button class="btn btn-ghost btn-sm" type="button" onclick="document.querySelector('#coaFormHelp').classList.toggle('is-open');">Format</button>
          </div>
        </div>
      </form>

      <div id="coaFormHelp" class="collapse" style="margin-top:10px;">
        <div class="small-note">
          Contoh kod: <strong>A11000</strong> = A (Aset) + 1 (Kelas) + 1 (Sub Kelas) + 000 (Siri).<br/>
          Tip: Gunakan <strong>0</strong> pada sub kelas/siri untuk akaun kumpulan (heading).
        </div>
      </div>

    </div>
  </div>

  <div class="card card-pad">
    <div class="h2">Nota ringkas</div>
    <div class="hr"></div>
    <div class="muted">
      Carta Akaun (COA) ini digunakan oleh modul Lejar Am, AR, AP, Aset, dsb.<br/>
      Untuk PBT, contoh akaun hasil: <strong>Cukai Taksiran</strong>, <strong>Lesen</strong>, <strong>Sewaan</strong>, <strong>Kompaun</strong>.
    </div>
    <div style="height:10px"></div>
    <div style="display:flex; gap:8px; flex-wrap:wrap;">
      <span class="badge info">SAGA</span>
      <span class="badge info">Akruan</span>
      <span class="badge info">Multi-tenant</span>
    </div>
  </div>
</div>

<div style="height:14px"></div>

<div class="card">
  <div class="card-pad">
    <div class="h2">Senarai Carta Akaun (COA)</div>
    <div class="muted">Majlis: <?= h(tenant_label()) ?> • <?= h((string)count($rows)) ?> rekod</div>
  </div>

  <div class="card-pad" style="padding-top:0;">
    <div class="table-wrap">
      <table class="table" data-quick='[{"text":"+ Akaun","href":"#","action":"scrollTo","target":"#coaTop"},{"text":"Import","action":"alert","message":"Mockup: fungsi import Excel akan dibina kemudian."}]'
             data-filters='[{"label":"Jenis","column":1,"options":["Semua|","Aset (A)|A","Liabiliti (L)|L","Ekuiti (E)|E","Hasil (H)|H","Belanja (B)|B"]},{"label":"Status","column":6,"options":["Semua|","Aktif|Aktif","Tidak Aktif|Tidak Aktif"]}]'>
        <thead>
          <tr>
            <th>Kod</th>
            <th>Jenis Akaun</th>
            <th>Kelas</th>
            <th>Sub Kelas</th>
            <th>Siri</th>
            <th>Perihal</th>
            <th>Status</th>
            <th>Kuat kuasa</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $r): ?>
            <?php
              $seg = saga_parse_kod((string)($r['kod'] ?? ''));
              $jenisKod = (string)($r['jenis_kod'] ?? $seg['jenis_kod']);
              $kelas = (string)($r['kelas'] ?? $seg['kelas']);
              $sub = (string)($r['sub_kelas'] ?? $seg['sub_kelas']);
              $siri = (string)($r['siri'] ?? $seg['siri']);
            ?>
            <tr>
              <td><strong><?= h($r['kod']) ?></strong></td>
              <td><?= h($jenisKod . ' — ' . saga_jenis_label($jenisKod)) ?></td>
              <td><?= h($kelas) ?></td>
              <td><?= h($sub) ?></td>
              <td><?= h($siri) ?></td>
              <td><?= h($r['perihal']) ?></td>
              <td><?= h($r['status']) ?></td>
              <td><?= h($r['kuat_kuasa']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <div class="small-note">Tip: guna <span class="kbd">Ctrl</span> + <span class="kbd">K</span> untuk carian global.</div>
  </div>
</div>

<script>
// Preview kod COA (client-side) – mock sahaja.
document.addEventListener('DOMContentLoaded', function () {
  function pad3(v){
    v = (v || '').toString().replace(/\D/g,'');
    v = v.substring(0,3);
    return v.padStart(3,'0');
  }
  function digit1(v){
    v = (v || '').toString().replace(/\D/g,'');
    return (v === '' ? '0' : v.substring(0,1));
  }
  function update(){
    var jenis = (document.getElementById('coa_jenis') || {}).value || 'A';
    var kelas = digit1((document.getElementById('coa_kelas') || {}).value);
    var sub = digit1((document.getElementById('coa_sub') || {}).value);
    var siri = pad3((document.getElementById('coa_siri') || {}).value);
    var kod = (jenis + kelas + sub + siri).toUpperCase();
    var out = document.getElementById('coa_preview');
    if (out) out.value = kod;
  }
  ['coa_jenis','coa_kelas','coa_sub','coa_siri'].forEach(function(id){
    var el = document.getElementById(id);
    if (el) el.addEventListener('input', update);
    if (el) el.addEventListener('change', update);
  });
  update();
});
</script>
