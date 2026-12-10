</div>
<script>
document.querySelectorAll('input.mascara-data').forEach(c => c.addEventListener('input', () => {
  const n = c.value.replace(/\D/g, '').slice(0, 8);
  c.value = n.length > 4 ? n.slice(0, 2) + '/' + n.slice(2, 4) + '/' + n.slice(4)
          : n.length > 2 ? n.slice(0, 2) + '/' + n.slice(2) : n;
}));
document.querySelectorAll('input.mascara-hora').forEach(c => c.addEventListener('input', () => {
  const n = c.value.replace(/\D/g, '').slice(0, 4);
  c.value = n.length > 2 ? n.slice(0, 2) + ':' + n.slice(2) : n;
}));
document.querySelectorAll('textarea[maxlength]').forEach(c => {
  const max = c.maxLength, aviso = document.createElement('span');
  aviso.className = 'dica contagem';
  c.insertAdjacentElement('afterend', aviso);
  const conta = () => { aviso.textContent = c.value.length + ' de ' + max + ' caracteres'; aviso.classList.toggle('no-limite', c.value.length >= max * 0.9); };
  c.addEventListener('input', conta); conta();
});
</script>
<script>
let t;
function zerar(){ clearTimeout(t); t = setTimeout(()=>{ location.href='logout.php?expirou=1'; }, 300000); }
['mousemove','keydown','click','touchstart'].forEach(e => document.addEventListener(e, zerar));
zerar();
</script>
</body>
</html>
