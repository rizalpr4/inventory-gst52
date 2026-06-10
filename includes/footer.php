  </div><!-- end .content -->
</div><!-- end .main -->
<script>
setTimeout(()=>{
  document.querySelectorAll('.alert').forEach(a=>{
    a.style.transition='opacity 0.4s';
    a.style.opacity='0';
    setTimeout(()=>a.remove(),400);
  });
},4000);
function openModal(id){document.getElementById(id).classList.add('show');}
function closeModal(id){document.getElementById(id).classList.remove('show');}
document.addEventListener('click',e=>{
  if(e.target.classList.contains('modal-overlay')) e.target.classList.remove('show');
});
</script>
</body>
</html>
