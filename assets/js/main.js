document.querySelectorAll('[data-validate]').forEach(form=>{
  form.addEventListener('submit',event=>{
    form.querySelectorAll('[data-id]').forEach(input=>{
      const v=input.value.trim();
      input.setCustomValidity(v && (!/^[1-9][0-9]*$/.test(v) || Number(v)>2147483647)?'Enter a valid positive whole-number ID.':'');
    });
    form.querySelectorAll('input[required]:not([type=password])').forEach(input=>{
      if(!input.value.trim())input.setCustomValidity('This field is required.');
    });
    if(!form.checkValidity()){event.preventDefault();event.stopImmediatePropagation();form.classList.add('was-validated');form.querySelector(':invalid')?.focus();}
  });
  form.querySelectorAll('input').forEach(input=>input.addEventListener('input',()=>input.setCustomValidity('')));
});
document.querySelectorAll('[data-condition]').forEach(select=>{
  const update=()=>{document.getElementById('damage-warning').hidden=select.value!=='DAMAGED';};
  select.addEventListener('change',update);update();
});
document.querySelectorAll('[data-damage-confirm]').forEach(form=>form.addEventListener('submit',event=>{
  if(form.querySelector('[data-condition]').value==='DAMAGED' && !window.confirm('Apply the $25.00 damage penalty and remove this copy from available stock?'))event.preventDefault();
}));
document.querySelectorAll('[data-confirm]').forEach(form=>form.addEventListener('submit',event=>{if(!window.confirm(form.dataset.confirm))event.preventDefault();}));
