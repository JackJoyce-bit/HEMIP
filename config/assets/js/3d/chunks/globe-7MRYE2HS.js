import{a as dt}from"./chunk-MFWV2QEA.js";import{c as Nt}from"./chunk-O4GLPLAQ.js";import{a as I}from"./chunk-RMPF43B6.js";import{A as R,D as Ot,E as zt,G as Tt,L as _t,U as Gt,V as W,Z as U,_ as It,ba as Lt,c as Ft,ca as Vt,d as Ct,ea as ut,f as Rt,g as L,ha as Ut,k as p,n as B,r as C,s as V,t as Pt,u as w,v as q,z as Et}from"./chunk-TIMP7JP2.js";I.registerPlugin(dt);var ft=new V("#23a8eb"),Yt=new V("#7fd0f7"),K=new V("#ff4a3f"),N={lat:-4.7692,lon:11.8636},Zt=[{lat:-4.27,lon:15.28},{lat:.42,lon:9.45},{lat:4.05,lon:9.7},{lat:-8.84,lon:13.23},{lat:14.7,lon:-17.5},{lat:-1.29,lon:36.82},{lat:-26.2,lon:28.05},{lat:30.04,lon:31.24},{lat:5.36,lon:-4},{lat:33.57,lon:-7.59}],k=[[-17.5,14.7],[-16.5,19.5],[-13,27.5],[-9.8,31.5],[-6.5,35.5],[-1.5,35.2],[3,36.8],[10,37.3],[11,33.5],[15,32.2],[20,32.7],[25,31.8],[32.5,31.3],[33.5,28],[36.5,22],[38.5,17.5],[43.2,12.5],[51.2,11.8],[48.5,6.5],[45,2],[41,-1.5],[39.3,-5.5],[40.5,-10.5],[40.6,-15],[35,-19.8],[35.5,-24],[32.8,-26.5],[32.5,-29],[30,-31.5],[27,-33.7],[22,-34.2],[18.4,-34.2],[17.2,-29.5],[14.5,-22.5],[11.8,-17.2],[13.8,-12],[12.2,-6],[9,-1],[9.8,3.5],[8.5,4.5],[5.5,4.3],[2,6.2],[-3,5],[-7.8,4.4],[-11.5,7],[-13.2,9],[-16.8,12.5]];function jt(a,r){let i=!1;for(let l=0,s=k.length-1;l<k.length;s=l,l+=1){let[c,d]=k[l],[u,v]=k[s];d>r!=v>r&&a<(u-c)*(r-d)/(v-d)+c&&(i=!i)}return i}function g(a,r,i=1){let l=p.degToRad(a),s=p.degToRad(r);return new B(Math.cos(l)*Math.sin(s)*i,Math.sin(l)*i,Math.cos(l)*Math.cos(s)*i)}function Jt(a,r,i){let l=g(a.lat,a.lon),s=g(r.lat,r.lon),c=Math.acos(p.clamp(l.dot(s),-1,1)),d=.07+.32*(c/Math.PI),u=[];for(let v=0;v<=i;v+=1){let x=v/i,P=l.clone().multiplyScalar(Math.sin((1-x)*c)).add(s.clone().multiplyScalar(Math.sin(x*c)));P.divideScalar(Math.sin(c)).normalize().multiplyScalar(1.004+d*Math.sin(Math.PI*x)),u.push(P)}return u}var Z={transparent:!0,depthWrite:!1,blending:Rt,blendSrc:L,blendDst:L,blendSrcAlpha:L,blendDstAlpha:L},Qt=`
  attribute float aSize;
  attribute float aAlpha;
  uniform float uK;
  varying float vAlpha;
  void main() {
    vec4 mv = modelViewMatrix * vec4(position, 1.0);
    gl_PointSize = max(aSize * uK / -mv.z, 1.0);
    vAlpha = aAlpha;
    gl_Position = projectionMatrix * mv;
  }
`,$t=`
  uniform vec3 uColor;
  uniform float uOpacity;
  varying float vAlpha;
  void main() {
    float d = length(gl_PointCoord - 0.5) * 2.0;
    if (d > 1.0) discard;
    float a = pow(1.0 - d, 1.5) * uOpacity * vAlpha;
    gl_FragColor = vec4(uColor * a, a);
  }
`,te=`
  attribute float aAlong;
  varying float vAlong;
  void main() {
    vAlong = aAlong;
    gl_Position = projectionMatrix * modelViewMatrix * vec4(position, 1.0);
  }
`,ee=`
  uniform vec3 uColor;
  uniform float uOpacity;
  uniform float uReveal;
  uniform float uHead;
  varying float vAlong;
  void main() {
    if (vAlong > uReveal) discard;
    float d = uHead - vAlong;
    float pulse = (d > 0.0 && d < 0.2) ? 1.0 - d / 0.2 : 0.0;
    vec3 col = mix(uColor, vec3(1.0, 0.82, 0.78), pulse);
    float a = uOpacity * (0.55 + pulse * 1.7);
    gl_FragColor = vec4(col * a, a);
  }
`,oe=`
  varying vec2 vUv;
  void main() {
    vUv = uv;
    gl_Position = projectionMatrix * modelViewMatrix * vec4(position, 1.0);
  }
`,ne=`
  uniform vec3 uColor;
  uniform float uOpacity;
  uniform float uGradient;
  varying vec2 vUv;
  void main() {
    float a = uOpacity * mix(1.0, 1.0 - vUv.y, uGradient);
    gl_FragColor = vec4(uColor * a, a);
  }
`,ae=`
  varying vec3 vN;
  varying vec3 vV;
  void main() {
    vN = normalize(normalMatrix * normal);
    vec4 mv = modelViewMatrix * vec4(position, 1.0);
    vV = normalize(-mv.xyz);
    gl_Position = projectionMatrix * mv;
  }
`,re=`
  uniform vec3 uColor;
  varying vec3 vN;
  varying vec3 vV;
  void main() {
    float i = pow(max(0.0, 0.62 - dot(vN, vV)), 2.8) * 0.85;
    gl_FragColor = vec4(uColor * i, i);
  }
`;function X(a,r){return new U({...Z,vertexShader:Qt,fragmentShader:$t,uniforms:{uColor:{value:a.clone()},uOpacity:{value:r},uK:{value:100}}})}function Dt(a,r,i=2){return new U({...Z,vertexShader:te,fragmentShader:ee,uniforms:{uColor:{value:a.clone()},uOpacity:{value:r},uReveal:{value:i},uHead:{value:-1}}})}function Ht(a,r,i=0){return new U({...Z,side:Ct,vertexShader:oe,fragmentShader:ne,uniforms:{uColor:{value:a.clone()},uOpacity:{value:r},uGradient:{value:i}}})}function Y(a,r,i,l){let s=new q;s.setAttribute("position",new w(a,3)),s.setAttribute("aSize",new w(r,1)),s.setAttribute("aAlpha",new w(i,1));let c=new Tt(s,l);return c.frustumCulled=!1,c}function de(a,{reduce:r}){let i=a.querySelector(".globe-canvas");if(!i)return;let l;try{l=new Ut({canvas:i,alpha:!0,antialias:!0,powerPreference:"high-performance"})}catch{return}l.setClearColor(0,0);let s=window.innerWidth<800,c=Math.min(window.devicePixelRatio||1,s?1.5:2);l.setPixelRatio(c);let d=new Pt,u=new Vt(30,1,.1,50),v=6;u.position.set(0,0,v);let x=new ut(13625599,2.4);x.position.set(-3,3.2,5),d.add(x);let P=new ut(2337003,2.2);P.position.set(4,1,-3),d.add(P),d.add(new Lt(8376567,331547,.55));let y=new C;d.add(y);let E=new C;E.rotation.z=.26,y.add(E);let J=new C;E.add(J);let f=new C;f.rotation.x=p.degToRad(N.lat),J.add(f),f.add(new R(new W(1,64,48),new It({color:867168,roughness:.88,metalness:0,emissive:403007,emissiveIntensity:.5})));let Bt=new R(new W(1.16,64,48),new U({...Z,side:Ft,vertexShader:ae,fragmentShader:re,uniforms:{uColor:{value:ft.clone()}}}));y.add(Bt);let j=[],M=72;for(let t=-180;t<180;t+=15)for(let e=0;e<M;e+=1){let n=g(-90+180*e/M,t,1.001),o=g(-90+180*(e+1)/M,t,1.001);j.push(n.x,n.y,n.z,o.x,o.y,o.z)}for(let t=-75;t<=75;t+=15)for(let e=0;e<M;e+=1){let n=g(t,-180+360*e/M,1.001),o=g(t,-180+360*(e+1)/M,1.001);j.push(n.x,n.y,n.z,o.x,o.y,o.z)}let Q=new q;Q.setAttribute("position",new w(new Float32Array(j),3)),Q.setAttribute("aAlong",new w(new Float32Array(j.length/3),1));let mt=new zt(Q,Dt(ft,.55));mt.frustumCulled=!1,f.add(mt);let D=Nt(11),O=[];for(let t=-36;t<=38;t+=2.3)for(let e=-19;e<=52;e+=2.3){let n=e+(D()-.5)*1.4,o=t+(D()-.5)*1.4;jt(n,o)&&O.push(g(o,n,1.004))}let pt=new Float32Array(O.length*3);O.forEach((t,e)=>t.toArray(pt,e*3));let qt=new Float32Array(O.length).map(()=>.022+D()*.012),Wt=Y(pt,qt,new Float32Array(O.length).fill(1),X(Yt,.95));f.add(Wt);let z=[];for(let t=-80;t<=80;t+=6){let e=6/Math.max(Math.cos(p.degToRad(t)),.25);for(let n=-180;n<180;n+=e)jt(n,t)||z.push(g(t,n+(D()-.5)*2,1.003))}let vt=new Float32Array(z.length*3);z.forEach((t,e)=>t.toArray(vt,e*3)),f.add(Y(vt,new Float32Array(z.length).fill(.017),new Float32Array(z.length).fill(.8),X(ft,.9)));let b=Zt.map((t,e)=>{let n=Jt(t,N,64),o=new Float32Array(n.length*3),h=new Float32Array(n.length);n.forEach((ct,F)=>{ct.toArray(o,F*3),h[F]=F/(n.length-1)});let A=new q;A.setAttribute("position",new w(o,3)),A.setAttribute("aAlong",new w(h,1));let G=new Ot(A,Dt(K,1,0));return G.frustumCulled=!1,f.add(G),{pts:n,line:G,reveal:0,head:-.3,order:e}}),ht=new Float32Array(b.length*3),gt=new Float32Array(b.length),Kt=new Float32Array(b.length).fill(1),$=Y(ht,gt,Kt,X(new V("#ffd9d4"),1));f.add($);let T=g(N.lat,N.lon,1).normalize(),_=new C;_.position.copy(T),_.quaternion.setFromUnitVectors(new B(0,1,0),T),f.add(_);let yt=new _t(.004,.016,.5,14,1,!0);yt.translate(0,.25,0),_.add(new R(yt,Ht(K,.8,1)));let kt=new R(new W(.014,16,12),new Et({color:16738911}));_.add(kt);let Xt=new Float32Array(T.clone().multiplyScalar(1.006).toArray()),tt=Y(Xt,new Float32Array([.12]),new Float32Array([1]),X(K,.9));f.add(tt);let et=[0,1,2].map(()=>{let t=Ht(K,0,0),e=new R(new Gt(.018,.026,72),t);return e.position.copy(T.clone().multiplyScalar(1.004)),e.quaternion.setFromUnitVectors(new B(0,0,1),T),f.add(e),{ring:e,mat:t,o:0,s:1}}),S={intro:r?1:0,scroll:0,sway:0},m={x:0,y:0,sx:0,sy:0},wt=100,At=-1;function xt(){let t=a.clientWidth,e=a.clientHeight;if(!t||!e)return;l.setSize(t,e,!1),u.aspect=t/e,u.updateProjectionMatrix();let o=2*Math.tan(p.degToRad(u.fov/2))*v/e,h=t>=800,A=h?Math.min(e*.43,t*.3):Math.min(t*.5,e*.3),G=h?t*.78:t*.74,ct=h?e*.52:e*.7;y.position.set((G-t/2)*o,-(ct-e/2)*o,0),y.userData.base=A*o,wt=e*c/(2*Math.tan(p.degToRad(u.fov/2)))*y.userData.base,f.children.forEach(F=>{F.isPoints&&(F.material.uniforms.uK.value=wt)}),ot(),r&&bt()}function ot(){let t=S.intro,e=(y.userData.base||1)*(.78+.22*p.smootherstep(t,0,1));y.scale.setScalar(e),J.rotation.y=-p.degToRad(N.lon)-(1-t)*1.6+S.sway+S.scroll*.9,E.rotation.x=m.sy*.12,E.rotation.y=m.sx*.18;let n=Math.min(1,t*1.6);n!==At&&(i.style.opacity=String(n),At=n),b.forEach((o,h)=>{o.line.material.uniforms.uReveal.value=o.reveal,o.line.material.uniforms.uHead.value=o.head;let A=p.clamp(Math.round(o.head*(o.pts.length-1)),0,o.pts.length-1);o.pts[A].toArray(ht,h*3),gt[h]=o.head>0&&o.head<1.02?.075:0}),$.geometry.attributes.position.needsUpdate=!0,$.geometry.attributes.aSize.needsUpdate=!0,et.forEach(o=>{o.mat.uniforms.uOpacity.value=o.o,o.ring.scale.setScalar(o.s)})}let H=I.timeline({paused:!0});r||(I.to(S,{intro:1,duration:2.6,ease:"power3.out",delay:.15}),b.forEach((t,e)=>{I.to(t,{reveal:1.02,duration:1.6,ease:"power2.out",delay:1+e*.12}),H.fromTo(t,{head:-.3},{head:1.12,duration:2.1+e%4*.35,ease:"power1.inOut",repeat:-1,repeatDelay:1.2+e%3*.9},2.2+e*.55)}),et.forEach((t,e)=>{H.fromTo(t,{s:1,o:.85},{s:11,o:0,duration:3.4,ease:"power1.out",repeat:-1},e*1.13)}),dt.create({trigger:a,start:"top top",end:"bottom top",scrub:.6,onUpdate:t=>{S.scroll=t.progress}}));let nt=!0,at=!1,rt=0,it=performance.now(),lt=0;function Mt(t){rt=requestAnimationFrame(Mt);let e=Math.min((t-it)/1e3,.05);it=t,lt+=e,m.sx+=(m.x-m.sx)*Math.min(e*2.5,1),m.sy+=(m.y-m.sy)*Math.min(e*2.5,1),S.sway=Math.sin(lt*.17)*.42,tt.geometry.attributes.aSize.array[0]=.11+Math.sin(lt*2.4)*.025,tt.geometry.attributes.aSize.needsUpdate=!0,ot(),l.render(d,u)}function bt(){ot(),l.render(d,u)}function st(){at||r||!nt||document.hidden||(at=!0,it=performance.now(),H.play(),rt=requestAnimationFrame(Mt))}function St(){at=!1,cancelAnimationFrame(rt),H.pause()}if(a.addEventListener("pointermove",t=>{let e=a.getBoundingClientRect();m.x=(t.clientX-e.left)/e.width*2-1,m.y=-((t.clientY-e.top)/e.height*2-1)}),a.addEventListener("pointerleave",()=>{m.x=0,m.y=0}),"IntersectionObserver"in window&&new IntersectionObserver(t=>{nt=t[0].isIntersecting,nt?st():St()},{rootMargin:"80px 0px"}).observe(a),document.addEventListener("visibilitychange",()=>{document.hidden?St():st()}),a.classList.add("globe--rendered"),new ResizeObserver(xt).observe(a),xt(),r){b.forEach(t=>{t.reveal=1.02,t.head=-1}),et.forEach((t,e)=>{t.s=2.5+e*2.6,t.o=.55-e*.16}),bt();return}st()}export{de as initGlobe};
