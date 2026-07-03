// Saat tombol "Bayar" diklik
var payButton = document.getElementById('pay-button');
payButton.addEventListener('click', function () {
    // SnapToken didapat dari PHP backend
    window.snap.pay('<?= $snapToken ?>', {
        onSuccess: function(result){
            // Redirect ke halaman sukses / update database via AJAX
            window.location.href = "order_status.php?order_id=<?= $order_id ?>&status=success";
        },
        onPending: function(result){
            alert("Menunggu pembayaran!");
        },
        onError: function(result){
            alert("Pembayaran gagal!");
        }
    });
});