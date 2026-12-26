// Menyusun Dokumen Perancangan Teknis (Word) dari naskah.md di folder ini. Jalankan: node gambar.cjs && node susun.cjs
// Butuh: npm docx, LibreOffice (nomor halaman daftar isi), pdftotext.
const fs=require('fs'),path=require('path');let D;try{D=require('docx')}catch{D=require(require('child_process').execSync('npm root -g').toString().trim()+'/docx')}
const {Document,Packer,Paragraph,TextRun,Table,TableRow,TableCell,ImageRun,WidthType,ShadingType,BorderStyle,AlignmentType,HeadingLevel,Footer,Header,PageNumber,LevelFormat,TableOfContents,VerticalAlign}=D;
const F='Arial',BIRU='1F4E79',L=9638; // lebar isi A4 dengan tepi 2 cm
const lari=(t,o={})=>t.split(/(\*\*.+?\*\*|`.+?`)/).filter(Boolean).map(s=>s.startsWith('**')?new TextRun({text:s.slice(2,-2),bold:true,...o}):s.startsWith('`')?new TextRun({text:s.slice(1,-1),font:'Courier New',...o}):new TextRun({text:s,...o}));
const ukuran=f=>{const b=fs.readFileSync(f);if(f.endsWith('.png'))return[b.readUInt32BE(16),b.readUInt32BE(20)];let i=2;while(i<b.length){const m=b[i+1],n=b.readUInt16BE(i+2);if(m>=0xC0&&m<=0xC2)return[b.readUInt16BE(i+7),b.readUInt16BE(i+5)];i+=2+n}};
const garis={style:BorderStyle.SINGLE,size:4,color:'9FB3C8'},semua={top:garis,bottom:garis,left:garis,right:garis};
const sel=(t,w,o={})=>new TableCell({width:{size:w,type:WidthType.DXA},borders:semua,verticalAlign:o.kepala?VerticalAlign.CENTER:VerticalAlign.TOP,shading:o.isi?{type:ShadingType.CLEAR,fill:o.isi,color:'auto'}:undefined,margins:{top:o.tinggi?170:60,bottom:o.tinggi?170:60,left:100,right:100},
 children:t.split('<br>').map(x=>new Paragraph({keepNext:!!o.ikat,spacing:{before:0,after:20},alignment:o.tengah?AlignmentType.CENTER:AlignmentType.LEFT,children:lari(x,{size:20,...(o.kepala?{bold:true,color:'FFFFFF'}:{})})}))});
const tabel=(baris,lebar,tinggi)=>{const n=baris[0].length;let w=lebar||Array(n).fill(100/n);const j=w.reduce((a,b)=>a+b);w=w.map(x=>Math.floor(x/j*L));w[n-1]+=L-w.reduce((a,b)=>a+b);
 return new Table({width:{size:L,type:WidthType.DXA},columnWidths:w,rows:baris.map((b,i)=>{if(b.length!==n)throw Error('kolom tidak sama: '+b.join('|'));return new TableRow({tableHeader:i===0,cantSplit:true,children:b.map((t,k)=>sel(t,w[k],i===0?{kepala:true,isi:BIRU,ikat:true}:{isi:i%2?undefined:'F4F7FA',tinggi,ikat:(baris.length<=7||i<3)&&i<baris.length-1}))})})})};
function susun(nama,entri){const teks=fs.readFileSync(path.join(__dirname,nama),'utf8').split('\n');const meta={};let i=1;while(teks[i]!=='---'){const m=teks[i].match(/^(\w+): (.*)/);if(m)meta[m[1]]=m[2];i++}i++;
 const a=[],kepala=[];let baru=false,lebarNanti,judulNanti,ng=0,nt=0,daftar=0;const P=(t,o={})=>a.push(new Paragraph({children:lari(t),spacing:{after:120,line:276},...o}));
 a.push(new Paragraph({heading:HeadingLevel.TITLE,children:[new TextRun(meta.judul)]}));P(meta.sub,{spacing:{after:140},border:{bottom:{style:BorderStyle.SINGLE,size:12,color:BIRU,space:6}}});
 a.push(new Paragraph({spacing:{after:140},children:lari(`${meta.versi}  |  Status: draf untuk ditinjau tim`,{size:19,color:'51606F'})}));
 const isiDaftar=()=>{a.push(new Paragraph({spacing:{before:200,after:100},keepNext:true,children:[new TextRun({text:'Daftar isi',bold:true,size:28,color:BIRU})]}));a.push(new TableOfContents('Daftar isi',{hyperlink:true,headingStyleRange:'1-2',cachedEntries:entri}));baru=true};
 for(;i<teks.length;i++){let t=teks[i];if(!t.trim())continue;let m;
  if(t==='[DAFTAR ISI]'){isiDaftar();continue}if(t==='[HALAMAN BARU]'){baru=true;continue}
  if(m=t.match(/^(#{1,3}) (.*)/)){kepala.push([m[1].length,m[2]]);a.push(new Paragraph({pageBreakBefore:baru,heading:[HeadingLevel.HEADING_1,HeadingLevel.HEADING_2,HeadingLevel.HEADING_3][m[1].length-1],children:[new TextRun(m[2])]}));baru=false;continue}
  if(m=t.match(/^!\[(.*)\]\((\S+)(?: "(\d+)")?\)/)){const f=path.join(__dirname,m[2]),[w,h]=ukuran(f),W=(+(m[3]||100))/100*625,H=W*h/w;a.push(new Paragraph({alignment:AlignmentType.CENTER,keepNext:true,spacing:{before:120,after:60},children:[new ImageRun({type:m[2].endsWith('png')?'png':'jpg',data:fs.readFileSync(f),transformation:{width:Math.round(W),height:Math.round(H)},altText:{name:m[2],title:m[1],description:m[1]}})]}));a.push(new Paragraph({alignment:AlignmentType.CENTER,spacing:{after:180},children:lari(`Gambar ${++ng}. ${m[1]}`,{size:19,italics:true,color:'44525F'})}));continue}
  if(m=t.match(/^<!-- lebar: ([\d,]+) -->$/)){lebarNanti=m[1].split(',').map(Number);continue}
  if(m=t.match(/^\*\*Tabel\. (.*)\*\*$/)){judulNanti=m[1];continue}
  if(t.startsWith('|')){const b=[];while(teks[i]&&teks[i].startsWith('|')){if(!/^\|[-| ]+\|$/.test(teks[i]))b.push(teks[i].replace(/^\|\s?|\s?\|$/g,'').split('|').map(x=>x.trim()));i++}i--;
   if(judulNanti)a.push(new Paragraph({keepNext:true,spacing:{before:140,after:70},children:lari(`Tabel ${++nt}. ${judulNanti}`,{size:20,bold:true,color:'33414E'})}));a.push(tabel(b,lebarNanti));lebarNanti=judulNanti=undefined;a.push(new Paragraph({spacing:{before:0,after:0,line:200,lineRule:'exact'},children:[]}));continue}
  if(t.startsWith('> ')){const [j,...s]=t.slice(2).split(': ');const w={style:BorderStyle.SINGLE,size:24,color:BIRU,space:8};a.push(new Paragraph({spacing:{before:100,after:160,line:276},indent:{left:180,right:100},border:{left:w},shading:{type:ShadingType.CLEAR,fill:'EAF1F8',color:'auto'},children:[new TextRun({text:j+': ',bold:true,color:BIRU}),...lari(s.join(': '))]}));continue}
  if(m=t.match(/^- ([☐☒].*)/)){P(m[1],{indent:{left:500,hanging:320},spacing:{after:70,line:270}});continue}
  if(m=t.match(/^- (.*)/)){P(m[1],{numbering:{reference:'butir',level:0},spacing:{after:70,line:270}});continue}
  if(m=t.match(/^(\d+)\. (.*)/)){if(m[1]==='1')daftar++;P(m[2],{numbering:{reference:'angka',level:0,instance:daftar},spacing:{after:70,line:270}});continue}
  P(t)}
 const h=(s,b,f)=>({run:{font:F,size:s,bold:true,color:BIRU},paragraph:{spacing:{before:b,after:f},keepNext:true}});
 const lv=(format,text)=>[{level:0,format,text,alignment:AlignmentType.LEFT,style:{paragraph:{indent:{left:500,hanging:320}}}}];
 const doc=new Document({title:meta.judul,description:meta.sub,creator:'Direktorat Jabatan Fungsional Manajemen ASN',styles:{default:{document:{run:{font:F,size:22}},title:h(44,0,60),heading1:h(30,320,120),heading2:h(25,240,90),heading3:h(22,180,70)},paragraphStyles:[{id:'Kaki',name:'Kaki halaman',basedOn:'Normal',run:{size:17,color:'66737F'}},{id:'TOC1',name:'toc 1',basedOn:'Normal',next:'Normal',run:{bold:true,size:21},paragraph:{spacing:{before:80,after:30}}},{id:'TOC2',name:'toc 2',basedOn:'Normal',next:'Normal',run:{size:20},paragraph:{indent:{left:360},spacing:{before:0,after:20}}}]},
  numbering:{config:[{reference:'butir',levels:lv(LevelFormat.BULLET,'•')},{reference:'angka',levels:lv(LevelFormat.DECIMAL,'%1.')}]},
  sections:[{properties:{page:{margin:{top:1134,bottom:1134,left:1134,right:1134}}},headers:{default:new Header({children:[new Paragraph({spacing:{after:100},children:[new TextRun({text:'Dokumen Perancangan Teknis  |  '+meta.kode,size:17,color:'66737F'})]})]})},
  footers:{default:new Footer({children:[new Paragraph({style:'Kaki',alignment:AlignmentType.CENTER,children:[`${meta.kode}  |  Halaman `,PageNumber.CURRENT,' dari ',PageNumber.TOTAL_PAGES].map(c=>new TextRun({size:17,color:'66737F',children:[c]}))})]})},children:a}]});
 return{doc,kepala,meta}}
module.exports={susun};
if(require.main===module)(async()=>{const {execFileSync:x}=require('child_process'),os=require('os'),n='naskah.md';
 const kode=fs.readFileSync(path.join(__dirname,n),'utf8').match(/^berkas: (.*)$/m)[1],luar=path.join(__dirname,'..',kode+'.docx'),tmp=fs.mkdtempSync(os.tmpdir()+'/dok');
 let e;const tulis=async()=>{const r=susun(n,e);fs.writeFileSync(luar,await Packer.toBuffer(r.doc));try{x('zip',['-qd',luar,'*/'],{stdio:'ignore'})}catch{}return r};let r=await tulis();
 // nomor halaman daftar isi dihitung dari hasil PDF, dua putaran supaya mantap
 for(let p=0;p<2;p++){x('soffice',['-env:UserInstallation=file://'+tmp+'/p','--headless','--convert-to','pdf','--outdir',tmp,luar],{stdio:'ignore'});const hal=x('pdftotext',['-layout',path.join(tmp,kode+'.pdf'),'-']).toString().split('\f').map(s=>s.replace(/\s+/g,' '));let dari=0;
  e=r.kepala.filter(k=>k[0]<3).map(([l,t])=>{const c=t.replace(/\s+/g,' ');let q=hal.findIndex((s,i)=>i>=Math.max(dari,1)&&s.includes(c));if(q<0)q=dari;dari=q;return{title:t,level:l,page:q+1}});r=await tulis()}
 if(process.env.PDF)fs.copyFileSync(path.join(tmp,kode+'.pdf'),process.env.PDF);
 fs.rmSync(tmp,{recursive:true});console.log(path.basename(luar))})();
