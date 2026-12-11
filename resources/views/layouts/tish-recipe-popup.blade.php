<!doctype html>
<html lang="ar" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>إضافة وصفة</title>
<style>
*{box-sizing:border-box}body{margin:0;padding:18px;font-family:Arial,sans-serif;color:#30242a;background:#faf7f8;--border:#e8dce0}.page-header{display:none}.card{border:1px solid var(--border);border-radius:12px;background:white}.card-header,.card-body,.card-footer{padding:14px}.card-header{border-bottom:1px solid var(--border);font-weight:bold}.form-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}.form-label{display:block;font-weight:600;margin-bottom:6px}.form-input{width:100%;padding:10px;border:1px solid var(--border);border-radius:8px;font:inherit;background:white;color:inherit}.btn{display:inline-block;padding:10px 14px;border-radius:8px;border:1px solid #8d153b;color:#8d153b;background:white;text-decoration:none;cursor:pointer;font:inherit}.btn-gold{background:#8d153b;color:white}.alert-danger{background:#fee2e2;padding:12px;border-radius:8px;color:#991b1b}small{color:#71656a}@media(max-width:600px){.form-grid{grid-template-columns:1fr}}
</style>@stack('styles')</head><body>@yield('content')@stack('scripts')
<script>
document.addEventListener('DOMContentLoaded',function(){
 const form=document.querySelector('form[method="POST"]');
 if(form){
 const url=new URL(form.action,location.href);url.searchParams.set('recipe_popup','1');form.action=url.href;
 }
 document.querySelectorAll('a.btn-ghost').forEach(a=>{a.addEventListener('click',function(e){if(window.parent!==window){e.preventDefault();window.parent.document.getElementById('tish-recipe-dialog')?.close();}});});
});
</script></body></html>
