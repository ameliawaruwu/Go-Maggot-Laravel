<script>
  // Tampilkan / sembunyikan password (desain asli: ikon mata muncul saat password diisi)
  document.querySelectorAll('.password-box').forEach(function (box) {
    var input = box.querySelector('input[type="password"]');
    var eye = box.querySelector('.toggle-password');
    var lock = box.querySelector('.lock-icon');
    if (!input || !eye) return;

    function sync() {
      var filled = input.value.length > 0;
      eye.style.display = filled ? 'block' : 'none';
      if (lock) lock.style.display = filled ? 'none' : '';
    }

    input.addEventListener('input', sync);
    eye.addEventListener('click', function () {
      var show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      eye.querySelector('i').className = show ? 'ri-eye-line' : 'ri-eye-off-line';
    });
    sync();
  });
</script>
