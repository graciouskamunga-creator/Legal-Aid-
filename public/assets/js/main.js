// public/assets/js/main.js
document.addEventListener('DOMContentLoaded', function(){
  document.querySelectorAll('form[novalidate]').forEach(function(f){
    f.addEventListener('submit', function(e){
      if (!f.checkValidity()) {
        e.preventDefault();
        e.stopPropagation();
        f.classList.add('was-validated');
      }
    }, false);
  });
});
