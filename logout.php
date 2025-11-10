<?php
session_start();
session_destroy();
?>
<script>
localStorage.removeItem('usuarioLogueado');
localStorage.removeItem('rol');
window.location.href = 'index.html';
</script>
