<?php
// Path from admin/ to assets/
$_qPfx = '../';
?>
<link rel="stylesheet" href="<?= $_qPfx ?>assets/css/quill.snow.min.css">
<style>
.q-wrap{border:1px solid #ced4da;border-radius:8px;overflow:hidden;background:#fff;margin-bottom:4px;}
.q-wrap .ql-toolbar.ql-snow{background:#f8f9fa;border:none!important;border-bottom:1px solid #dee2e6!important;padding:6px 8px;}
.q-wrap .ql-container.ql-snow{border:none!important;font-size:14px;}
.q-wrap .ql-editor{min-height:280px;max-height:460px;overflow-y:auto;font-family:'Roboto','Noto Sans Sinhala',sans-serif;font-size:14px;line-height:1.8;padding:14px 16px;color:#2d2d2d;}
.q-wrap.q-si .ql-editor{font-family:'Noto Sans Sinhala','Roboto',sans-serif;line-height:2.1;}
.q-wrap .ql-editor h1,.q-wrap .ql-editor h2,.q-wrap .ql-editor h3{color:#0a3d6b;}
.q-wrap .ql-editor img{max-width:100%;height:auto;border-radius:6px;}
.q-wrap .ql-editor blockquote{border-left:4px solid #c8a415;padding:8px 16px;background:#f4f7fc;margin:12px 0;}
.q-wrap .ql-editor table{width:100%;border-collapse:collapse;}
.q-wrap .ql-editor td,.q-wrap .ql-editor th{border:1px solid #dee2e6;padding:7px 10px;}
.q-bar{background:#f8f9fa;border-top:1px solid #dee2e6;padding:2px 10px;font-size:11px;color:#adb5bd;text-align:right;}
.q-label{display:inline-block;font-size:10px;font-weight:700;padding:1px 8px;border-radius:20px;margin-bottom:3px;}
.q-en{background:#0a3d6b;color:#fff;}.q-si{background:#8B0000;color:#fff;}
</style>
<script src="<?= $_qPfx ?>assets/js/quill.min.js"></script>
<script>
(function(){
var TB=[
  [{header:[1,2,3,4,false]}],
  [{font:[]},{size:['small',false,'large','huge']}],
  ['bold','italic','underline','strike'],
  [{color:[]},{background:[]}],
  [{align:[]}],
  [{list:'ordered'},{list:'bullet'}],
  [{indent:'-1'},{indent:'+1'}],
  ['blockquote','code-block'],
  ['link','image'],
  ['clean']
];

function uploadImg(q){
  var inp=document.createElement('input');
  inp.type='file';inp.accept='image/jpeg,image/png,image/gif,image/webp';
  inp.click();
  inp.onchange=function(){
    var f=inp.files[0];if(!f)return;
    if(f.size>5242880){alert('Max 5MB');return;}
    var fd=new FormData();fd.append('file',f);
    document.body.style.cursor='wait';
    fetch('upload-image.php',{method:'POST',body:fd,credentials:'same-origin'})
      .then(function(r){return r.json();})
      .then(function(d){
        if(d.location){var r=q.getSelection(true);q.insertEmbed(r?r.index:0,'image',d.location);}
        else{alert('Upload failed: '+(d.error||'?'));}
      })
      .catch(function(e){alert('Error: '+e.message);})
      .finally(function(){document.body.style.cursor='default';});
  };
}

window.NWPEditors = window.NWPEditors || [];

function makeEditor(sel, si){
  var ta=document.querySelector(sel);
  if(!ta){console.error('Editor: not found: '+sel);return null;}

  // label
  var lbl=document.createElement('span');
  lbl.className='q-label '+(si?'q-si':'q-en');
  lbl.textContent=si?'සිංහල Content':'English Content';
  ta.parentNode.insertBefore(lbl,ta);

  // wrapper
  var w=document.createElement('div');
  w.className='q-wrap'+(si?' q-si':'');
  var ed=document.createElement('div');
  var bar=document.createElement('div');
  bar.className='q-bar';bar.textContent='0 words';
  w.appendChild(ed);w.appendChild(bar);
  ta.parentNode.insertBefore(w,ta);
  ta.style.display='none';

  var q=new Quill(ed,{
    theme:'snow',
    modules:{toolbar:{container:TB,handlers:{image:function(){uploadImg(q);}}}},
    placeholder:si?'සිංහල අන්තර්ගතය ලියන්න...':'Type English content here...'
  });

  // load existing
  var existing=(ta.value||'').trim();
  if(existing && existing!=='<p><br></p>'){
    q.clipboard.dangerouslyPasteHTML(existing);
  }

  function sync(){
    var html=q.root.innerHTML;
    ta.value=(html==='<p><br></p>')?'':html;
  }
  q.on('text-change',function(){
    sync();
    var wc=q.getText().trim().split(/\s+/).filter(function(x){return x.length>0;}).length;
    bar.textContent=wc+' words';
  });

  // store ref for form submit
  window.NWPEditors.push({q:q,ta:ta,sync:sync});
  return q;
}

window.initEditor   =function(s){return makeEditor(s,false);};
window.initEditorSi =function(s){return makeEditor(s,true);};

// sync all on any form submit
document.addEventListener('DOMContentLoaded',function(){
  document.querySelectorAll('form').forEach(function(form){
    form.addEventListener('submit',function(){
      (window.NWPEditors||[]).forEach(function(e){e.sync();});
    },true);
  });
});
})();
</script>
