import{E as ut,G as ft,Z as K,ca as vt,e as rt,f as st,g as T,ha as mt,k as G,n as lt,r as ct,s as B,t as dt,u as F,v as X}from"./chunk-TIMP7JP2.js";var wt=new B("#23a8eb"),pt=new B("#cfefff"),ht=new B("#d12c25"),yt=`
  attribute float aSize;
  attribute float aPhase;
  attribute vec3 aColor;
  uniform float uTime;
  uniform float uPixelRatio;
  uniform float uFocus;
  varying vec3 vColor;
  varying float vAlpha;
  varying float vBlur;
  void main() {
    vec4 mv = modelViewMatrix * vec4(position, 1.0);
    float depth = -mv.z;
    float coc = clamp(abs(depth - uFocus) / uFocus, 0.0, 1.0);
    float twinkle = 0.78 + 0.22 * sin(uTime * 1.6 + aPhase * 6.2831);
    gl_PointSize = aSize * uPixelRatio * (1.0 + coc * 1.9) * (26.0 / depth);
    vColor = aColor;
    vBlur = coc;
    vAlpha = twinkle * (1.0 - coc * 0.5);
    gl_Position = projectionMatrix * mv;
  }
`,xt=`
  varying vec3 vColor;
  varying float vAlpha;
  varying float vBlur;
  void main() {
    float d = length(gl_PointCoord - 0.5);
    if (d > 0.5) discard;
    float core = pow(smoothstep(0.5, 0.0, d), 2.2);
    float disc = smoothstep(0.5, 0.4, d) * 0.28 + smoothstep(0.5, 0.0, d) * 0.22;
    float a = mix(core, disc, vBlur);
    gl_FragColor = vec4(vColor * 1.25, a * vAlpha);
  }
`;function bt(m,{reduce:_}){let x=document.createElement("canvas");x.className="hero-3d",x.setAttribute("aria-hidden","true"),m.insertBefore(x,m.querySelector(".hero-content"));let g;try{g=new mt({canvas:x,alpha:!0,antialias:!0,powerPreference:"high-performance"})}catch{x.remove();return}let k=window.innerWidth<768;g.setPixelRatio(Math.min(window.devicePixelRatio||1,k?1.25:1.75)),g.setClearColor(0,0);let I=new dt,s=new vt(50,1,.1,100),D=18;s.position.set(0,0,D);let f=k?44:100,N=f*7,O=k?5.2:4.4,c=new Float32Array(f*3),b=new Float32Array(f*3),d=new Float32Array(f*3),p=new Float32Array(f*3),Y=new Float32Array(f),Z=new Float32Array(f);for(let t=0;t<f;t+=1){c[t*3]=Math.random()*2-1,c[t*3+1]=Math.random()*2-1,c[t*3+2]=Math.random()*2-1,b[t*3]=(Math.random()-.5)*.0011,b[t*3+1]=(Math.random()-.5)*9e-4,b[t*3+2]=(Math.random()-.5)*7e-4;let n=Math.random(),e=n<.07?ht:n<.4?pt:wt;p[t*3]=e.r,p[t*3+1]=e.g,p[t*3+2]=e.b,Y[t]=5+Math.random()*8,Z[t]=Math.random()}let E=new ct;I.add(E);let R=new X;R.setAttribute("position",new F(d,3)),R.setAttribute("aColor",new F(p,3)),R.setAttribute("aSize",new F(Y,1)),R.setAttribute("aPhase",new F(Z,1));let J=new K({vertexShader:yt,fragmentShader:xt,transparent:!0,depthWrite:!1,blending:rt,uniforms:{uTime:{value:0},uPixelRatio:{value:g.getPixelRatio()},uFocus:{value:D}}}),Q=new ft(R,J);Q.frustumCulled=!1,E.add(Q);let A=new Float32Array(N*6),C=new Float32Array(N*6),M=new X;M.setAttribute("position",new F(A,3)),M.setAttribute("color",new F(C,3)),M.setDrawRange(0,0);let $=new ut(M,new K({vertexShader:"attribute vec3 color; varying vec3 vC; void main(){ vC = color; gl_Position = projectionMatrix * modelViewMatrix * vec4(position, 1.0); }",fragmentShader:"varying vec3 vC; void main(){ gl_FragColor = vec4(vC, max(vC.r, max(vC.g, vC.b))); }",transparent:!0,depthWrite:!1,blending:st,blendSrc:T,blendDst:T,blendSrcAlpha:T,blendDstAlpha:T}));$.frustumCulled=!1,E.add($);let L={x:16,y:9,z:7},o={x:0,y:0,active:!1,wx:0,wy:0},h={x:0,y:0},U=!0,j=!1,W=0,q=performance.now(),tt=0;function H(){let t=m.clientWidth,n=m.clientHeight;if(!t||!n)return;g.setSize(t,n,!1),s.aspect=t/n,s.updateProjectionMatrix();let e=2*Math.tan(G.degToRad(s.fov/2))*D;L.y=e/2*1.08,L.x=e*s.aspect/2*1.08,_&&ot()}function et(){let t=0,n=(i,v,r,z,a,w,u,P,S)=>{if(t>=N)return;let l=t*6;A[l]=i,A[l+1]=v,A[l+2]=r,A[l+3]=z,A[l+4]=a,A[l+5]=w,C[l]=P.r*u,C[l+1]=P.g*u,C[l+2]=P.b*u,C[l+3]=S.r*u,C[l+4]=S.g*u,C[l+5]=S.b*u,t+=1},e=new B,y=new B;for(let i=0;i<f;i+=1){let v=d[i*3],r=d[i*3+1],z=d[i*3+2];e.setRGB(p[i*3],p[i*3+1],p[i*3+2]);for(let a=i+1;a<f;a+=1){let w=v-d[a*3],u=r-d[a*3+1],P=z-d[a*3+2],S=w*w+u*u+P*P;if(S>O*O)continue;let l=(1-Math.sqrt(S)/O)*.9;y.setRGB(p[a*3],p[a*3+1],p[a*3+2]),n(v,r,z,d[a*3],d[a*3+1],d[a*3+2],l,e,y)}if(o.active){let a=v-o.wx,w=r-o.wy,u=Math.hypot(a,w);u<5.2&&n(v,r,z,o.wx,o.wy,0,(1-u/5.2)*1.1,e,pt)}}M.setDrawRange(0,t*2),M.attributes.position.needsUpdate=!0,M.attributes.color.needsUpdate=!0}function nt(t){for(let n=0;n<f;n+=1){let e=n*3;c[e]+=b[e]*t*60,c[e+1]+=b[e+1]*t*60,c[e+2]+=b[e+2]*t*60;for(let r=0;r<3;r+=1)(c[e+r]>1||c[e+r]<-1)&&(b[e+r]*=-1,c[e+r]=G.clamp(c[e+r],-1,1));let y=c[e]*L.x,i=c[e+1]*L.y,v=c[e+2]*L.z;if(o.active){let r=y-o.wx,z=i-o.wy,a=Math.hypot(r,z)||1;if(a<4){let w=(1-a/4)*.35;y+=(o.wx-y)*w*.12,i+=(o.wy-i)*w*.12}}d[e]=y,d[e+1]=i,d[e+2]=v}R.attributes.position.needsUpdate=!0}function ot(){_&&(nt(0),et()),g.render(I,s)}function it(t){W=requestAnimationFrame(it);let n=Math.min((t-q)/1e3,.05);q=t,tt+=n,h.x+=(o.x-h.x)*Math.min(n*3,1),h.y+=(o.y-h.y)*Math.min(n*3,1),s.position.x=h.x*1.4,s.position.y=h.y*.9,s.lookAt(0,0,0);let e=G.clamp(window.scrollY/Math.max(m.clientHeight,1),0,1);E.position.y=e*3.5,x.style.opacity=String(1-e*1.15);let i=new lt(h.x,h.y,.5).unproject(s).sub(s.position).normalize(),v=-s.position.z/i.z;o.wx=s.position.x+i.x*v,o.wy=s.position.y+i.y*v-E.position.y,J.uniforms.uTime.value=tt,nt(n),et(),g.render(I,s)}function V(){j||_||!U||document.hidden||(j=!0,q=performance.now(),W=requestAnimationFrame(it))}function at(){j=!1,cancelAnimationFrame(W)}m.addEventListener("pointermove",t=>{let n=m.getBoundingClientRect();o.x=(t.clientX-n.left)/n.width*2-1,o.y=-((t.clientY-n.top)/n.height*2-1),o.active=!0}),m.addEventListener("pointerleave",()=>{o.active=!1,o.x=0,o.y=0}),"IntersectionObserver"in window&&new IntersectionObserver(t=>{U=t[0].isIntersecting,U?V():at()},{threshold:0}).observe(m),document.addEventListener("visibilitychange",()=>{document.hidden?at():V()}),"ResizeObserver"in window&&new ResizeObserver(H).observe(m),window.addEventListener("resize",H),H(),x.classList.add("is-ready"),_?ot():V()}export{bt as initHeroNetwork};
