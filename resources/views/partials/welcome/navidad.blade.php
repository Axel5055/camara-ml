<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
@include('partials.head', ['title' => $title ?? 'Bienvenido'])
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;500;700&family=Mountains+of+Christmas:wght@700&display=swap" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/gsap@3.12.5/dist/gsap.min.js"></script>
<style>
  :root{
    --rojo:#e20e16;
    --dorado:#ffd36b;
    --noche:#0b1736;
  }
  *{margin:0;padding:0;box-sizing:border-box}
  html,body{height:100%}
  html{background:var(--noche)}
  body{
    font-family:'Montserrat',system-ui,sans-serif;
    background:linear-gradient(180deg,#07102a 0%,#122655 55%,#2a4b8d 100%);
    color:#fff;
    overflow-x:hidden;overflow-y:auto;
    display:flex;flex-direction:column;
    min-height:100%;
  }
  #particulas{position:fixed;inset:0;width:100%;height:100%;pointer-events:none;z-index:4}

  /* Serie de luces */
  .luces{position:fixed;top:0;left:0;right:0;height:46px;display:flex;justify-content:space-between;padding:0 6px;overflow:hidden;pointer-events:none;z-index:3}
  .luces::before{content:'';position:absolute;left:0;right:0;top:3px;height:2px;background:#24523a}
  .foco{position:relative;flex:0 0 9px;height:15px;margin-top:5px;border-radius:50% 50% 50% 50% / 40% 40% 60% 60%;
    background:var(--color);box-shadow:0 0 12px 3px var(--color);animation:parpadeo 1.6s ease-in-out infinite}
  .foco::before{content:'';position:absolute;left:2px;top:-4px;width:5px;height:5px;background:#24523a;border-radius:1px}
  .foco:nth-child(4n+1){--color:#ff4d4d}
  .foco:nth-child(4n+2){--color:#ffd36b;animation-delay:.4s}
  .foco:nth-child(4n+3){--color:#4dd68a;animation-delay:.8s}
  .foco:nth-child(4n){--color:#5cc8ff;animation-delay:1.2s}
  @media (max-width:640px){ .foco:nth-child(n+17){display:none} }
  @keyframes parpadeo{ 0%,100%{opacity:1} 50%{opacity:.35} }

  /* Nieve del suelo */
  .colinas{position:fixed;left:0;bottom:0;width:100%;height:20vh;min-height:90px;pointer-events:none;z-index:0}

  .escena{position:relative;z-index:1;flex:1 0 auto;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:1.6vmin;padding:34px 16px 6px;width:100%}

  .logo{position:relative;width:min(84vw,520px,43vh);aspect-ratio:1/1;flex:none}
  .luna{position:absolute;inset:-2%;border-radius:50%;
    background:radial-gradient(circle,#ffffff 0%,#ffffff 62%,#eef5ff 100%);
    box-shadow:0 0 30px 6px rgba(255,255,255,.55),0 0 110px 34px rgba(160,200,255,.3)}
  .capa{position:absolute;display:block}
  .capa img{width:100%;height:100%;display:block;user-select:none;-webkit-user-drag:none}
  #gorro{z-index:2}
  #gorro img{height:auto;filter:drop-shadow(0 3px 3px rgba(0,0,0,.2))}

  #rooster{
    -webkit-mask-image:linear-gradient(115deg,#000 40%,transparent 60%);
            mask-image:linear-gradient(115deg,#000 40%,transparent 60%);
    -webkit-mask-size:300% 100%;mask-size:300% 100%;
    -webkit-mask-position:100% 0;mask-position:100% 0;
    transform-origin:60% 100%;
  }

  .canto{position:absolute;pointer-events:none;overflow:visible}
  .canto path{fill:none;stroke:var(--rojo);stroke-width:7;stroke-linecap:round;opacity:0}

  .recorte{position:absolute;overflow:hidden}
  .recorte .capa{position:absolute;inset:0}

  .brillo{
    position:absolute;inset:0;pointer-events:none;
    background:linear-gradient(105deg,transparent 35%,rgba(255,255,255,.85) 50%,transparent 65%);
    background-size:250% 100%;background-position:150% 0;
    -webkit-mask-size:100% 100%;mask-size:100% 100%;
  }

  .bienvenida{text-align:center;opacity:0;max-width:100%;margin-top:1.4vmin;text-shadow:0 2px 10px rgba(4,10,30,.6)}
  .bienvenida .fiestas{font-family:'Mountains of Christmas','Montserrat',cursive;font-weight:700;color:var(--dorado);font-size:clamp(22px,4.6vmin,42px);line-height:1.1}
  .bienvenida h1{font-weight:300;font-size:clamp(16px,2.8vmin,26px);letter-spacing:.5em;text-transform:uppercase;padding-left:.5em}
  .bienvenida h1 b{font-weight:700}
  .bienvenida .usuario{margin-top:.6vmin;font-weight:700;font-size:clamp(19px,3.4vmin,32px);letter-spacing:.08em;color:#fff;text-transform:uppercase;overflow-wrap:anywhere}
  .bienvenida p.subtitulo{margin-top:.8vmin;font-size:clamp(10px,1.5vmin,13px);letter-spacing:.2em;color:#c4d4f5;text-transform:uppercase}

  .carga{flex:none;width:min(70vw,42vmin,340px);min-width:200px;height:6px;background:rgba(255,255,255,.18);border-radius:6px;overflow:hidden;opacity:0;position:relative}
  /* Bastón de caramelo */
  .carga span{position:absolute;inset:0;transform-origin:left;transform:scaleX(0);border-radius:6px;
    background:repeating-linear-gradient(135deg,var(--rojo) 0 8px,#fff 8px 16px)}
  .porcentaje{font-size:12px;letter-spacing:.2em;color:#c4d4f5;opacity:0;font-variant-numeric:tabular-nums;text-align:center}

  .acciones{display:flex;gap:12px;opacity:0;pointer-events:none;margin-top:.6vmin}
  .btn{
    display:inline-block;text-decoration:none;text-align:center;
    font-family:inherit;font-size:13px;font-weight:500;letter-spacing:.25em;text-transform:uppercase;
    padding:13px 34px;border-radius:40px;cursor:pointer;border:1.5px solid var(--dorado);
    background:var(--rojo);color:#fff;transition:transform .25s, box-shadow .25s;
    box-shadow:0 8px 24px rgba(0,0,0,.35);
  }
  .btn:hover{transform:translateY(-2px);box-shadow:0 12px 30px rgba(255,211,107,.35)}

  /* Santa estacionado en la nieve */
  .pista{position:relative;z-index:2;flex:none;display:flex;justify-content:center;align-items:flex-end;gap:2vw;padding:0 8px 30px;pointer-events:none}
  .estacionado{width:min(62vw,440px,34vh);opacity:0}
  .estacionado img,.vuelo img{display:block;width:100%;height:auto;user-select:none;-webkit-user-drag:none}
  .estacionado img{filter:drop-shadow(0 10px 8px rgba(30,60,110,.35))}

  /* Regalos: cada capa ocupa el mismo lienzo, así encajan solas y se animan por separado */
  .regalos{position:relative;flex:none;width:min(28vw,220px,17vh);aspect-ratio:759/532;filter:drop-shadow(0 8px 6px rgba(30,60,110,.35))}
  .regalo{position:absolute;inset:0;width:100%;height:100%;opacity:0;user-select:none;-webkit-user-drag:none}
  .destello{position:absolute;width:11%;aspect-ratio:1;background:#fff6c9;opacity:0;
    clip-path:polygon(50% 0,60% 40%,100% 50%,60% 60%,50% 100%,40% 60%,0 50%,40% 40%)}

  /* Santa cruzando el cielo */
  .vuelo{position:fixed;left:0;top:0;width:min(66vw,520px);opacity:0;pointer-events:none;z-index:5;will-change:transform}
  .vuelo img{filter:drop-shadow(0 0 14px rgba(255,230,160,.65))}

  .cortina{position:fixed;inset:0;background:var(--rojo);transform:scaleY(0);transform-origin:bottom;z-index:10;pointer-events:none}

  .saltar{position:fixed;right:16px;bottom:8px;z-index:6;font-size:11px;letter-spacing:.2em;color:#4a628f;text-transform:uppercase;cursor:pointer;user-select:none;padding:4px}
  .saltar:hover{color:var(--rojo)}

  /* Pantallas anchas (y móvil horizontal): regalos y Santa en esquinas opuestas */
  @media (min-aspect-ratio:5/4) and (min-width:900px), (orientation:landscape) and (max-height:500px){
    .pista{position:fixed;left:0;right:0;bottom:2vh;justify-content:space-between;padding:0 1.5vw}
    .estacionado{width:min(28vw,500px,60vh)}
    .regalos{width:min(21vw,340px,40vh);margin-bottom:1vh}
    .saltar{right:auto;left:50%;transform:translateX(-50%);bottom:2px}
  }
  @media (min-aspect-ratio:5/4) and (min-width:900px) and (min-height:501px){
    .logo{width:min(520px,52vh)}
  }
  @media (orientation:landscape) and (max-height:500px){
    .logo{width:40vh}
    .escena{padding-top:28px}
    .btn{padding:9px 28px}
    /* Abajo no hay sitio: "Saltar" sube a la esquina, bajo las luces */
    .saltar{left:auto;right:8px;transform:none;top:26px;bottom:auto;color:#c4d4f5}
  }
  @media (max-width:480px){
    .bienvenida h1{letter-spacing:.3em;padding-left:.3em}
    .bienvenida p.subtitulo{letter-spacing:.12em}
  }
</style>
@if ($autoEnter ?? false)
<noscript><meta http-equiv="refresh" content="1;url={{ $destination }}"></noscript>
@endif
</head>
<body data-test="welcome-navidad">

@php
    $capas = [
        'rooster' => [175, 69, 798, 628],
        'ml' => [295, 561, 644, 710],
        'grupo' => [280, 733, 656, 782],
        'comercial' => [167, 805, 862, 852],
        'lineL' => [153, 894, 280, 900],
        'lineR' => [744, 894, 871, 900],
        'tag' => [280, 886, 744, 911],
    ];
    $estiloCapa = fn (array $b): string => sprintf(
        'left:%s%%;top:%s%%;width:%s%%;height:%s%%',
        $b[0] / 1024 * 100,
        $b[1] / 1024 * 100,
        ($b[2] - $b[0]) / 1024 * 100,
        ($b[3] - $b[1]) / 1024 * 100,
    );
    $imagen = fn (string $k): string => asset('images/bienvenida/'.$k.'.png');
    $santa = asset('images/bienvenida/navidad/santa.webp');
@endphp

<canvas id="particulas"></canvas>

<div class="luces" aria-hidden="true">
  @for ($i = 0; $i < 28; $i++)
    <span class="foco"></span>
  @endfor
</div>

<svg class="colinas" viewBox="0 0 1440 200" preserveAspectRatio="none" aria-hidden="true">
  <path fill="#7f9fd6" d="M0 110 C200 40 420 60 640 110 S1080 150 1440 60 V200 H0 Z"/>
  <path fill="#c9dbf6" d="M0 150 C260 90 520 100 760 140 S1200 100 1440 130 V200 H0 Z"/>
  <path fill="#f4f8ff" d="M0 176 C300 140 560 150 860 170 S1260 150 1440 162 V200 H0 Z"/>
</svg>

<main class="escena">
  <div class="logo" id="logo">
    <div class="luna" id="luna"></div>

    <div class="capa" id="rooster" style="{{ $estiloCapa($capas['rooster']) }}"><img src="{{ $imagen('rooster') }}" alt="ML Grupo Comercial"></div>

    <div class="recorte" style="{{ $estiloCapa($capas['ml']) }}">
      <div class="capa" id="ml"><img src="{{ $imagen('ml') }}" alt=""></div>
      <div class="brillo" id="brillo" style="-webkit-mask-image:url({{ $imagen('ml') }});mask-image:url({{ $imagen('ml') }})"></div>
    </div>

    @foreach (['grupo', 'comercial', 'lineL', 'lineR', 'tag'] as $clave)
      <div class="capa" id="{{ $clave }}" style="{{ $estiloCapa($capas[$clave]) }}"><img src="{{ $imagen($clave) }}" alt=""></div>
    @endforeach

    <div class="capa" id="gorro" style="left:{{ 496 / 1024 * 100 }}%;top:{{ 27 / 1024 * 100 }}%;width:{{ 215 / 1024 * 100 }}%"><img src="{{ asset('images/bienvenida/navidad/gorro.png') }}" alt=""></div>

    <svg class="canto" id="canto" viewBox="0 0 120 120" style="left:{{ 790 / 1024 * 100 }}%;top:{{ 70 / 1024 * 100 }}%;width:{{ 120 / 1024 * 100 }}%;height:{{ 120 / 1024 * 100 }}%">
      <path d="M20 40 Q40 60 20 80"/>
      <path d="M45 25 Q75 60 45 95"/>
      <path d="M70 10 Q110 60 70 110"/>
    </svg>
  </div>

  <div class="bienvenida" id="bienvenida">
    <p class="fiestas">¡Felices fiestas!</p>
    <h1>Bienvenido</h1>
    @if (filled($userName ?? null))
      <div class="usuario">{{ $userName }}</div>
    @endif
    <p class="subtitulo" id="subtitulo">{{ $subtitle ?? 'Sistema de cámaras de refrigeración' }}</p>
  </div>
  <div class="carga" id="carga"><span></span></div>
  <div class="porcentaje" id="porcentaje">0%</div>
  @if (! ($autoEnter ?? false))
    <div class="acciones" id="acciones">
      <a class="btn" id="entrar" href="{{ $destination }}">{{ $buttonLabel }}</a>
    </div>
  @endif
</main>

<div class="pista">
  <div class="regalos" id="regalos" aria-hidden="true">
    {{-- De atrás hacia adelante. "Centro" gira la caja al caer; "apoyo" es su base, para los brincos --}}
    @foreach (['atras' => ['48% 35%', '48% 70%'], 'plata' => ['17% 78%', '17% 99%'], 'dorado' => ['49% 77%', '49% 98%'], 'blanco' => ['82% 68%', '82% 100%']] as $caja => [$centro, $apoyo])
      <img class="regalo" data-centro="{{ $centro }}" data-apoyo="{{ $apoyo }}" src="{{ asset('images/bienvenida/navidad/regalos-'.$caja.'.webp') }}" alt="">
    @endforeach
    @foreach ([[6, 48], [30, 4], [82, 16], [90, 46], [46, 62]] as [$izquierda, $arriba])
      <span class="destello" style="left:{{ $izquierda }}%;top:{{ $arriba }}%"></span>
    @endforeach
  </div>
  <div class="estacionado" id="estacionado"><img src="{{ $santa }}" alt="Santa en su trineo"></div>
</div>

<div class="vuelo" id="vuelo" aria-hidden="true"><img src="{{ $santa }}" alt=""></div>

<div class="saltar" id="saltar">Saltar ›</div>
<div class="cortina" id="cortina"></div>

<script>
const URL_SISTEMA = @json($destination);
const AUTO_ENTRAR = @json((bool) ($autoEnter ?? false));
const TEXTO_CARGA = @json($loadingText ?? '');

const logo = document.getElementById('logo');
const rooster = document.getElementById('rooster');
const ml = document.getElementById('ml');
const brillo = document.getElementById('brillo');
const vuelo = document.getElementById('vuelo');
const estacionado = document.getElementById('estacionado');

/* ===================== NIEVE Y DESTELLOS ===================== */
const cv = document.getElementById('particulas'), ctx = cv.getContext('2d');
const DPR = Math.min(window.devicePixelRatio || 1, 2);
let W, H, parts = [];
function resize(){ W = cv.width = innerWidth * DPR; H = cv.height = innerHeight * DPR; }
addEventListener('resize', resize); resize();
const copo = () => ({
  tipo: 'copo', x: Math.random() * W, y: -10, w: Math.random() * Math.PI * 2,
  vx: (Math.random() - .5) * .3 * DPR, vy: (Math.random() * .8 + .35) * DPR,
  r: (Math.random() * 2.4 + .8) * DPR, a: Math.random() * .55 + .3, decay: 0, g: 0, c: '255,255,255'
});
const COLORES = ['255,211,107', '226,14,22', '77,214,138', '255,255,255'];
const chispa = (x, y, fuerza, color) => ({
  tipo: 'chispa', x, y, vx: (Math.random() - .5) * fuerza * DPR, vy: (Math.random() - .65) * fuerza * DPR,
  r: (Math.random() * 3 + 1.2) * DPR, a: 1, decay: .012 + Math.random() * .016, g: .07 * DPR,
  c: color || COLORES[Math.floor(Math.random() * COLORES.length)]
});
for (let i = 0, total = innerWidth < 640 ? 55 : 110; i < total; i++) { const p = copo(); p.y = Math.random() * H; parts.push(p); }
const estado = { ambiente: 0 };
(function loop(){
  ctx.clearRect(0, 0, W, H);
  for (let i = parts.length - 1; i >= 0; i--) {
    const p = parts[i];
    p.vy += p.g; p.x += p.vx + (p.w !== undefined ? Math.sin((p.w += .018)) * .4 * DPR : 0); p.y += p.vy;
    if (p.decay) { p.a -= p.decay; p.vx *= .98; }
    if (p.a <= 0 || p.y > H + 20) { parts.splice(i, 1); if (!p.decay) parts.push(copo()); continue; }
    ctx.beginPath(); ctx.arc(p.x, p.y, p.r, 0, Math.PI * 2);
    ctx.fillStyle = `rgba(${p.c},${p.a * (p.decay ? 1 : estado.ambiente)})`; ctx.fill();
  }
  requestAnimationFrame(loop);
})();
function rafaga(n = 70){
  const c = logo.getBoundingClientRect();
  for (let i = 0; i < n; i++) parts.push(chispa((c.left + c.width * .62) * DPR, (c.top + c.height * .12) * DPR, 12));
}
/* Estela dorada detrás del trineo */
function estela(){
  const c = vuelo.getBoundingClientRect();
  for (let i = 0; i < 3; i++) {
    parts.push(chispa((c.right - c.width * .08 + Math.random() * 20) * DPR, (c.top + c.height * (.65 + Math.random() * .3)) * DPR, 2,
      Math.random() < .75 ? '255,211,107' : '255,255,255'));
  }
}

const cajas = [...document.querySelectorAll('.regalo')];
/* Punto del trineo (donde van los regalos) mientras cruza el cielo */
function cargaDelTrineo(){
  const t = vuelo.getBoundingClientRect();
  return { x: t.left + t.width * .76, y: t.top + t.height * .45 };
}
/* Cuánto hay que desplazar una caja desde su sitio en el montón para que salga del trineo */
function desdeElTrineo(caja, eje){
  const monton = document.getElementById('regalos').getBoundingClientRect();
  const [cx, cy] = caja.dataset.centro.split(' ').map((v) => parseFloat(v) / 100);
  const carga = cargaDelTrineo();
  return eje === 'x' ? carga.x - (monton.left + monton.width * cx) : carga.y - (monton.top + monton.height * cy);
}
function chispasDelTrineo(){
  const carga = cargaDelTrineo();
  for (let i = 0; i < 18; i++) parts.push(chispa(carga.x * DPR, carga.y * DPR, 5));
}
function confetiRegalos(){
  const c = document.getElementById('regalos').getBoundingClientRect();
  for (let i = 0; i < 45; i++) parts.push(chispa((c.left + c.width / 2) * DPR, (c.top + c.height * .35) * DPR, 9));
}
/* Ya en el suelo: cada caja brinca y se menea por turnos, y los destellos parpadean. */
function animarRegalos(){
  cajas.forEach((caja, i) => {
    const salto = i === 0 ? -3 : -9;
    const giro = i % 2 ? -4 : 4;
    gsap.timeline({ repeat: -1, repeatDelay: 1.9, delay: 6.4 + i * .45 })
      .set(caja, { transformOrigin: caja.dataset.apoyo })
      .to(caja, { scaleY: .93, scaleX: 1.04, duration: .14, ease: 'power1.out' })
      .to(caja, { yPercent: salto, scaleY: 1.04, scaleX: .98, duration: .22, ease: 'power2.out' })
      .to(caja, { yPercent: 0, scaleY: .96, scaleX: 1.03, duration: .2, ease: 'power2.in' })
      .to(caja, { scaleY: 1, scaleX: 1, duration: .25, ease: 'back.out(3)' })
      .to(caja, { keyframes: { rotate: [0, giro / 2, -giro / 3, giro / 6, 0] }, duration: .55, ease: 'sine.inOut' });
  });
  gsap.utils.toArray('.destello').forEach((destello, i) => {
    gsap.fromTo(destello, { opacity: 0, scale: .2, rotate: 0 },
      { opacity: 1, scale: 1, rotate: 90, duration: .55, yoyo: true, repeat: -1, repeatDelay: .5, delay: 5.8 + i * .37, ease: 'sine.inOut', immediateRender: false });
  });
}

/* ===================== LÍNEA DE TIEMPO ===================== */
let tl;
function construir(){
  gsap.set(rooster, { webkitMaskPosition: '100% 0', maskPosition: '100% 0', opacity: 1, scale: .92, rotate: 0, filter: 'blur(6px) drop-shadow(0 0 0 rgba(226,14,22,0))' });
  gsap.set('#luna', { opacity: 0, scale: .6 });
  gsap.set(ml, { yPercent: 110 });
  gsap.set(brillo, { backgroundPosition: '150% 0' });
  gsap.set('#grupo', { clipPath: 'inset(0 50% 0 50%)', opacity: 1 });
  gsap.set('#comercial', { opacity: 0, scaleX: 1.25, filter: 'blur(8px)' });
  gsap.set('#lineL', { scaleX: 0, transformOrigin: 'right center' });
  gsap.set('#lineR', { scaleX: 0, transformOrigin: 'left center' });
  gsap.set('#tag', { opacity: 0, y: 10 });
  gsap.set('#gorro', { opacity: 0, y: () => -innerHeight * .35, rotate: -50 });
  gsap.set('#canto path', { opacity: 0, scale: .6, transformOrigin: '0% 50%' });
  gsap.set(['#bienvenida', '#carga', '#porcentaje', '#acciones'].filter(s => document.querySelector(s)), { opacity: 0, y: 12 });
  gsap.set('#carga span', { scaleX: 0 });
  if (document.getElementById('acciones')) { gsap.set('#acciones', { pointerEvents: 'none' }); }
  gsap.set(estacionado, { opacity: 0, x: () => innerWidth, rotate: 0 });
  gsap.set(logo, { y: 0 });
  cajas.forEach((caja) => gsap.set(caja, { opacity: 0, transformOrigin: caja.dataset.centro }));

  /* El reno mira a la izquierda: el trineo cruza de derecha a izquierda, pasando sobre la luna. */
  const alturaVuelo = () => vuelo.offsetHeight;

  tl = gsap.timeline({ defaults: { ease: 'power3.out' } });
  tl
    .to('#luna', { opacity: 1, scale: 1, duration: 1.4 }, 0)
    .to({}, { duration: .01, onStart: () => gsap.to(estado, { ambiente: 1, duration: 2 }) }, 0)
    .set(vuelo, { opacity: 1 }, .5)
    .fromTo(vuelo, { x: () => innerWidth + 30 }, { x: () => -vuelo.offsetWidth - 40, duration: 3.4, ease: 'none', onUpdate: estela, immediateRender: false }, .5)
    .fromTo(vuelo, { y: () => innerHeight * .46 }, { y: () => Math.max(24, innerHeight * .2 - alturaVuelo() / 2), duration: 1.9, ease: 'sine.out', immediateRender: false }, .5)
    .to(vuelo, { y: () => innerHeight * .24, duration: 1.5, ease: 'sine.inOut' }, 2.4)
    .fromTo(vuelo, { rotate: 12 }, { rotate: -7, duration: 3.4, ease: 'sine.inOut', immediateRender: false }, .5)
    .set(vuelo, { opacity: 0 }, 3.9)
    .to(rooster, { webkitMaskPosition: '0% 0', maskPosition: '0% 0', duration: 1.6, ease: 'power2.inOut' }, .5)
    .to(rooster, { scale: 1, filter: 'blur(0px) drop-shadow(0 0 0 rgba(226,14,22,0))', duration: 1.4 }, .6)
    .to(rooster, { rotate: -3, duration: .18, ease: 'power2.out' }, 2.05)
    .to(rooster, { rotate: 0, duration: .9, ease: 'elastic.out(1,.35)' }, 2.23)
    .to('#canto path', { opacity: 1, scale: 1, duration: .35, stagger: .1, ease: 'back.out(2)' }, 2.1)
    .to('#canto path', { opacity: 0, x: 12, duration: .5, stagger: .1, ease: 'power1.in' }, 2.55)
    .to(ml, { yPercent: 0, duration: 1, ease: 'back.out(1.6)' }, 2.2)
    .to(brillo, { backgroundPosition: '-50% 0', duration: 1.1, ease: 'power2.inOut' }, 3.1)
    .to('#grupo', { clipPath: 'inset(0 0% 0 0%)', duration: .8, ease: 'power3.inOut' }, 2.6)
    .to('#comercial', { opacity: 1, scaleX: 1, filter: 'blur(0px)', duration: .9 }, 2.9)
    .to(['#lineL', '#lineR'], { scaleX: 1, duration: .7, ease: 'power2.out' }, 3.3)
    .to('#tag', { opacity: 1, y: 0, duration: .8 }, 3.45)
    /* El gorrito cae sobre la cabeza del gallo */
    .to('#gorro', { opacity: 1, duration: .2 }, 2.8)
    .to('#gorro', { y: 0, duration: 1, ease: 'bounce.out' }, 2.8)
    .to('#gorro', { rotate: 24, duration: 1.2, ease: 'back.out(2.2)' }, 2.8)
    .add(() => rafaga(60), 3.5)
    .to('#bienvenida', { opacity: 1, y: 0, duration: .8 }, 3.8)
    .add(confetiRegalos, 4.55)
    /* Santa regresa y se estaciona en la nieve */
    .to(estacionado, { opacity: 1, duration: .2 }, 4.0)
    .to(estacionado, { x: 0, duration: 1.7, ease: 'power3.out' }, 4.0)
    .to(estacionado, { rotate: -3, duration: .25, ease: 'power1.out' }, 5.4)
    .to(estacionado, { rotate: 0, duration: .8, ease: 'elastic.out(1,.4)' }, 5.65)
    .to(['#carga', '#porcentaje'], { opacity: 1, y: 0, duration: .6, stagger: .1 }, 4.0)
    .to('#carga span', { scaleX: 1, duration: 2.2, ease: 'power1.inOut',
        onUpdate: function(){ document.getElementById('porcentaje').textContent = (TEXTO_CARGA ? TEXTO_CARGA + ' ' : '') + Math.round(this.progress() * 100) + '%'; } }, 4.2)
    .to(['#carga', '#porcentaje'], { opacity: 0, y: -8, duration: .4 }, 6.5);

  /* Antes de que Santa salga de la pantalla, los regalos se le caen del trineo, uno por uno,
     y rebotan hasta formar el montón. */
  cajas.forEach((caja, i) => {
    const salida = 2.35 + i * .27;
    tl.add(chispasDelTrineo, salida)
      .to(caja, { opacity: 1, duration: .12, ease: 'none' }, salida)
      .fromTo(caja, { x: () => desdeElTrineo(caja, 'x') }, { x: 0, duration: 1.3, ease: 'power1.out', immediateRender: false }, salida)
      .fromTo(caja, { y: () => desdeElTrineo(caja, 'y') }, { y: 0, duration: 1.3, ease: 'bounce.out', immediateRender: false }, salida)
      .fromTo(caja, { scale: .45, rotate: i % 2 ? 300 : -300 }, { scale: 1, rotate: 0, duration: 1.3, ease: 'power1.out', immediateRender: false }, salida);
  });

  if (AUTO_ENTRAR) {
    tl.add(() => salir(), 6.9);
  } else {
    /* Sin carga que mostrar, el botón ocupa su lugar */
    tl.set(['#carga', '#porcentaje'], { display: 'none' }, 6.9)
      .to('#acciones', { opacity: 1, y: 0, duration: .6, pointerEvents: 'auto' }, 6.9);
  }

  gsap.to(logo, { y: -7, duration: 2.6, ease: 'sine.inOut', yoyo: true, repeat: -1, delay: 4.2 });
  gsap.to('#estacionado img', { y: -7, duration: 1.8, ease: 'sine.inOut', yoyo: true, repeat: -1, delay: 5.7 });
  animarRegalos();
}

let saliendo = false;
function salir(evento){
  if (evento) { evento.preventDefault(); }
  if (saliendo) { return; }
  saliendo = true;
  gsap.timeline()
    .to(estacionado, { x: () => -innerWidth * 1.1, y: () => -innerHeight * .35, rotate: 10, duration: .8, ease: 'power2.in' }, 0)
    .to('.escena', { scale: .96, opacity: 0, duration: .5, ease: 'power2.in' }, .1)
    .to('#cortina', { scaleY: 1, duration: .6, ease: 'power3.inOut' }, .55)
    .add(() => { location.href = URL_SISTEMA; });
}

/* Al volver con el botón "atrás" del navegador no debe quedarse la cortina roja */
addEventListener('pageshow', (evento) => { if (evento.persisted) { location.reload(); } });

const botonEntrar = document.getElementById('entrar');
if (botonEntrar) { botonEntrar.addEventListener('click', salir); }
document.getElementById('saltar').addEventListener('click', () => {
  if (AUTO_ENTRAR) { salir(); } else if (tl) { tl.progress(1); }
});

// Respaldo: si la animación no arranca (sin internet, GSAP no cargó), entra igual.
if (AUTO_ENTRAR) { setTimeout(() => { location.href = URL_SISTEMA; }, 14000); }

const imagenes = [...document.images].map(i => i.decode().catch(() => {}));
/* Con tope de espera: la animación arranca aunque una imagen o fuente tarde en prepararse. */
Promise.race([
  Promise.all([...imagenes, document.fonts.ready]),
  new Promise((listo) => setTimeout(listo, 3000)),
]).then(construir);
</script>
</body>
</html>
