import '../css/app.css'
import {createApp,h,type DefineComponent} from 'vue'
import {createInertiaApp} from '@inertiajs/vue3'
import PrimeVue from 'primevue/config'
import Aura from '@primeuix/themes/aura'


const pages = import.meta.glob<{default: DefineComponent & {layout?: unknown}}>('./Pages/**/*.vue')
createInertiaApp({
 title: title => title ? title+' · Tayka GRC' : 'Tayka GRC',
 resolve: async name => {
 const page=await pages['./Pages/'+name+'.vue']()

 return page.default
 },
 setup({el,App,props,plugin}) {
 createApp({render:()=>h(App,props)}).use(plugin).use(PrimeVue,{theme:{preset:Aura, options:{darkModeSelector:false,cssLayer:{name:'primevue',order:'theme, base, primevue, components, utilities'}}}}).mount(el!)
 },
 progress:{color:'#0d9488'},
})
