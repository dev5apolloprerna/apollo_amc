import{k as a,j as e,n,a1 as l}from"./index-lqc2XRhe.js";import{T as o}from"./triangle-alert-DVQmzWx0.js";/**
 * @license lucide-react v0.460.0 - ISC
 *
 * This source code is licensed under the ISC license.
 * See the LICENSE file in the root directory of this source tree.
 */const m=a("CircleCheck",[["circle",{cx:"12",cy:"12",r:"10",key:"1mglay"}],["path",{d:"m9 12 2 2 4-4",key:"dzmm74"}]]);/**
 * @license lucide-react v0.460.0 - ISC
 *
 * This source code is licensed under the ISC license.
 * See the LICENSE file in the root directory of this source tree.
 */const d=a("CircleX",[["circle",{cx:"12",cy:"12",r:"10",key:"1mglay"}],["path",{d:"m15 9-6 6",key:"1uzhvr"}],["path",{d:"m9 9 6 6",key:"z0biqf"}]]);/**
 * @license lucide-react v0.460.0 - ISC
 *
 * This source code is licensed under the ISC license.
 * See the LICENSE file in the root directory of this source tree.
 */const x=a("Info",[["circle",{cx:"12",cy:"12",r:"10",key:"1mglay"}],["path",{d:"M12 16v-4",key:"1dtifu"}],["path",{d:"M12 8h.01",key:"e9boi3"}]]),y={info:x,success:m,warning:o,danger:d};function p({tone:s="info",title:c,children:r}){const t=l[s],i=y[s];return e.jsxs("div",{role:s==="danger"?"alert":"status",className:n("flex gap-3 rounded-lg px-4 py-3 text-sm",t),children:[e.jsx(i,{className:"mt-0.5 h-4 w-4 shrink-0","aria-hidden":!0}),e.jsxs("div",{children:[c&&e.jsx("p",{className:"font-semibold",children:c}),r&&e.jsx("div",{className:n(c&&"mt-0.5","text-ink-muted"),children:r})]})]})}export{p as A,m as C};
