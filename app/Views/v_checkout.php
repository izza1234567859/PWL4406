<?= $this->extend('layout') ?>
<?= $this->section('content') ?>

<div class="row">
    <div class="col-lg-6">

        <?= form_open('buy', ['class' => 'row g-3']) ?>

        <!-- hidden input (CI4 safe) -->
        <?= form_hidden('username', session()->get('username')) ?>
        <input type="hidden" name="total_harga" id="total_harga" value="">

        <div class="col-12">
            <?= form_label('Nama', 'nama', ['class' => 'form-label']) ?>
            <?= form_input([
                'name'     => 'nama',
                'id'       => 'nama',
                'class'    => 'form-control',
                'value'    => session()->get('username'),
                'readonly' => true
            ]) ?>
        </div>

        <div class="col-12">
            <?= form_label('Alamat', 'alamat', ['class' => 'form-label']) ?>
            <?= form_input([
                'name'  => 'alamat',
                'id'    => 'alamat',
                'class' => 'form-control'
            ]) ?>
        </div>

        <div class="col-12">
            <?= form_label('Kelurahan', 'kelurahan', ['class' => 'form-label']) ?>
           <?= form_dropdown('kelurahan', [], '', ['id' => 'kelurahan', 'class' => 'form-control']) ?>
        </div>

        <div class="col-12">
            <?= form_label('Layanan', 'layanan', ['class' => 'form-label']) ?>
           <?= form_dropdown('layanan', [], '', ['id' => 'layanan', 'class' => 'form-control']) ?>
        </div>

        <div class="col-12">
            <?= form_label('Ongkir', 'ongkir', ['class' => 'form-label']) ?>
            <?= form_input([
                'name'     => 'ongkir',
                'id'       => 'ongkir',
                'class'    => 'form-control',
                'readonly' => true
            ]) ?>
        </div>
        <div class="col-12">
    <?= form_label('Kode Kupon', 'kupon_code', ['class' => 'form-label']) ?>
    <?= form_input([
        'name' => 'kupon_code',
        'id' => 'kupon_code',
        'class' => 'form-control',
        'placeholder' => 'Contoh: HEMAT20'
    ]) ?>
    </div>

        <div class="col-12">
            <?= form_submit('submit', 'Buat Pesanan', ['class' => 'btn btn-primary']) ?>
        </div>

        <?= form_close() ?>

    </div>

    <div class="col-lg-6">
        <table class="table">
            <thead>
                <tr>
                    <th>Nama</th>
                    <th>Harga</th>
                    <th>Jumlah</th>
                    <th>Sub Total</th>
                </tr>
            </thead>

            <tbody>
                <?php if (!empty($items)) : ?>
                    <?php foreach ($items as $item) : ?>
                        <tr>
                            <td><?= $item['name'] ?></td>
                            <td><?= number_to_currency($item['price'], 'IDR') ?></td>
                            <td><?= $item['qty'] ?></td>
                            <td><?= number_to_currency($item['price'] * $item['qty'], 'IDR') ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>

               <tr>
    <td colspan="2"></td>
    <td>Subtotal</td>
    <td><?= number_to_currency($total, 'IDR') ?></td>
</tr>

<tr>
    <td colspan="2"></td>
    <td class="text-danger">
        Diskon Kupon
        <br>
        <small id="persenDiskon"></small>
    </td>

    <td class="text-danger">
        <span id="diskon">-Rp0</span>
    </td>
</tr>

<tr>
    <td colspan="2"></td>
    <td>PPN (12%)</td>
    <td id="ppn">Rp0</td>
</tr>

<tr>
    <td colspan="2"></td>
    <td>Biaya Admin</td>
    <td id="admin">Rp0</td>
</tr>

<tr>
    <td colspan="2"></td>
    <td class="text-success fw-bold">
        Subtotal (+PPN+Admin-Kupon)
    </td>

    <td class="fw-bold" id="subtotalBaru">
        Rp0
    </td>
</tr>

<tr>
    <td colspan="2"></td>
    <td class="fw-bold">
        Grand Total (incl. Ongkir)
    </td>

    <td>
        <span class="fw-bold fs-5" id="total">
            <?= number_to_currency($total, 'IDR') ?>
        </span>
    </td>
</tr>
            </tbody>
        </table>
    </div>

</div>

<?= $this->endSection() ?>
<?= $this->section('script') ?>
<script>
$(document).ready(function() {
let ongkir = 0;
let subtotal = <?= $total ?>;
let ppn = 0;
let admin = 0;
let diskon = 0;
let persen = "";
hitungTotal();

function hitungTotal() {

    ppn = subtotal * 0.12;

    if (subtotal <= 15000000) {
        admin = subtotal * 0.005;
    } else if (subtotal <= 35000000) {
        admin = subtotal * 0.007;
    } else {
        admin = subtotal * 0.009;
    }

    let kode = $("#kupon_code").val().toUpperCase();

    diskon = 0;
if (kode == "HEMAT20") {
    diskon = subtotal * 0.20;
    persen = "(20%)";
}
else if (kode == "HEMAT30") {
    diskon = subtotal * 0.30;
    persen = "(30%)";
}
else if (kode == "MEMBER25") {
    diskon = subtotal * 0.25;
    persen = "(25%)";
}

    let total = subtotal + ongkir + ppn + admin - diskon;
    let subtotalBaru = subtotal + ppn + admin - diskon;

    $("#ongkir").val(ongkir);
    $("#ppn").text("Rp " + ppn.toLocaleString('id-ID'));
    $("#admin").text("Rp " + admin.toLocaleString('id-ID'));
    $("#diskon").text("Rp " + diskon.toLocaleString('id-ID'));
    $("#persenDiskon").text(persen);
    $("#subtotalBaru").text("Rp " + subtotalBaru.toLocaleString('id-ID'));
    $("#total").text("Rp " + total.toLocaleString('id-ID'));
    $("#total_harga").val(total);
}

	$('#kelurahan').select2({
	    placeholder: 'Cari daerah tujuan',
	    minimumInputLength: 3,
        ajax: {
    url: '<?= site_url('ajax/destinations') ?>',
    dataType: 'json',
    delay: 300,
    data: function(params) {
        return {
            q: params.term
        };
    },
    processResults: function(data) {
        return data;
    },
    cache: true
} 
	});

    $("#kelurahan").on('change', function () {
    let id_kelurahan = $(this).val();

    $("#layanan").empty();
    ongkir = 0;
    hitungTotal(); 

    console.log(id_kelurahan);

    $.ajax({
    url: "<?= site_url('ajax/costs') ?>", 
    dataType: "json",
    data: {
        destination: id_kelurahan
    },
    success: function (data) { 
        data.forEach(function (item) {
            $("#layanan").append(
                $('<option>', {
                    value: item.cost,
                    text: `${item.description} (${item.service}) : estimasi ${item.etd}`
                })
            );
        });
    }
    
});

});
$("#layanan").on('change', function() {
    ongkir = parseInt($(this).val());
    hitungTotal();
});
$("#kupon_code").on("keyup change", function () {
    hitungTotal();
});
});
</script>
<?= $this->endSection() ?>