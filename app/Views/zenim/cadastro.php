<form class="card" id="f" novalidate>
  <div class="tag">● 15 dias grátis · sem cartão</div>
  <h1>Crie o portal de treinamentos <span class="shine">da sua empresa</span></h1>
  <p class="lead">Leva menos de 2 minutos. Ao terminar, você já entra como administrador e começa a cadastrar seus vídeos.</p>
  <div class="f"><label for="empresa">Nome da empresa</label><div class="in"><input id="empresa" maxlength="80" autocomplete="organization" placeholder="Ex.: Acme Sistemas"></div><div class="e" data-e="empresa"></div></div>
  <div class="f"><label for="slug">Endereço do portal</label><div class="in"><span class="pre">app.zenim.me/</span><input id="slug" maxlength="30" autocapitalize="none" spellcheck="false" placeholder="acme" style="padding-left:2px"></div><div class="e" data-e="slug"></div></div>
  <div class="f"><label for="cnpj">CNPJ</label><div class="in"><input id="cnpj" inputmode="numeric" maxlength="18" placeholder="00.000.000/0000-00"></div><div class="e" data-e="cnpj"></div></div>
  <div class="row">
    <div class="f"><label for="nome">Seu nome</label><div class="in"><input id="nome" maxlength="120" autocomplete="name"></div><div class="e" data-e="nome"></div></div>
    <div class="f"><label for="fone">WhatsApp</label><div class="in"><input id="fone" inputmode="tel" maxlength="16" autocomplete="tel" placeholder="(00) 00000-0000"></div><div class="e" data-e="fone"></div></div>
  </div>
  <div class="f"><label for="email">E-mail</label><div class="in"><input id="email" type="email" maxlength="150" autocomplete="email"></div><div class="e" data-e="email"></div></div>
  <div class="row">
    <div class="f"><label for="user">Usuário de acesso</label><div class="in"><input id="user" maxlength="30" autocapitalize="none" autocomplete="username"></div><div class="e" data-e="user"></div></div>
    <div class="f"><label for="pw">Senha</label><div class="in"><input id="pw" type="password" maxlength="200" autocomplete="new-password" placeholder="8+ letras e números"></div><div class="e" data-e="pw"></div></div>
  </div>
  <div class="msg" id="m" hidden></div>
  <button class="btn" id="b" type="submit">Criar meu portal grátis</button>
  <p class="note">Ao criar, você concorda em usar o portal para treinamentos da sua empresa. Depois de 15 dias o portal fica bloqueado até a contratação de um plano — seus dados ficam guardados.</p>
</form>
<script>
(function(){
  var $=function(i){return document.getElementById(i)}, CSRF=<?= json_encode($csrf) ?>, slugEdited=false;
  function slugify(s){return s.normalize('NFD').replace(/[̀-ͯ]/g,'').toLowerCase().replace(/[^a-z0-9]+/g,'-').replace(/^-+|-+$/g,'').slice(0,30)}
  $('empresa').addEventListener('input',function(){ if(!slugEdited) $('slug').value=slugify(this.value) });
  $('slug').addEventListener('input',function(){ slugEdited=true; this.value=this.value.toLowerCase().replace(/[^a-z0-9-]/g,'') });
  $('cnpj').addEventListener('input',function(){var d=this.value.replace(/\D/g,'').slice(0,14);this.value=d.replace(/^(\d{2})(\d)/,'$1.$2').replace(/^(\d{2})\.(\d{3})(\d)/,'$1.$2.$3').replace(/\.(\d{3})(\d)/,'.$1/$2').replace(/(\d{4})(\d)/,'$1-$2')});
  $('fone').addEventListener('input',function(){var d=this.value.replace(/\D/g,'').slice(0,11);this.value=d.length>10?d.replace(/^(\d{2})(\d{5})(\d{0,4})/,'($1) $2-$3'):d.replace(/^(\d{2})(\d{4})(\d{0,4})/,'($1) $2-$3').replace(/-$/,'')});
  $('f').addEventListener('submit',async function(ev){
    ev.preventDefault(); var b=$('b'); b.disabled=true; b.textContent='Criando seu portal…'; $('m').hidden=true;
    document.querySelectorAll('[data-e]').forEach(function(x){x.textContent='';x.previousElementSibling.classList.remove('err')});
    var body={csrf:CSRF}; ['empresa','slug','cnpj','nome','fone','email','user','pw'].forEach(function(k){body[k]=$(k).value});
    try{
      var r=await fetch('/cadastro/api',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(body),credentials:'same-origin'}); var j=await r.json();
      if(j.ok){ b.textContent='Pronto! Abrindo seu portal…'; location.href=j.url; return }
      if(j.errors){ var first=null; Object.keys(j.errors).forEach(function(k){var e=document.querySelector('[data-e="'+k+'"]'); if(e){e.textContent=j.errors[k]; e.previousElementSibling.classList.add('err'); first=first||$(k)}}); if(first)first.focus() }
      else { $('m').textContent=j.message||'Não foi possível criar agora.'; $('m').hidden=false }
    }catch(e){ $('m').textContent='Sem conexão. Tente de novo.'; $('m').hidden=false }
    b.disabled=false; b.textContent='Criar meu portal grátis';
  });
  $('empresa').focus();
})();
</script>
