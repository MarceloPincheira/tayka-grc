<script setup lang="ts">
import { Head } from '@inertiajs/vue3'
import { ShieldCheck } from 'lucide-vue-next'
import AccessibilityDialog from '../../../Design/AccessibilityDialog.vue'

defineProps<{ title: string, description: string }>()
function ridge(n:number){
 const pts=[]
 for(let x=-10;x<=820;x+=5){
 const y=315+3.7*n-145*Math.exp(-((x-170-n*2)**2)/26000)-126*Math.exp(-((x-620+n*1.5)**2)/52000)+24*Math.sin(x/77+n/20)+6*Math.cos(x/33+n/13)
 pts.push(x+','+y.toFixed(1))
 }
 return pts.join(' ')
}
</script>
<template>
<Head :title="title" />
<main class="min-h-dvh bg-white grid lg:grid-cols-[48fr_52fr]">
 <section class="hidden lg:flex min-h-dvh self-start sticky top-0 overflow-hidden flex-col px-[5.2vw] py-14 justify-between text-on-inverse bg-[#092d38]" style="background-image:radial-gradient(ellipse at 84% 52%,#16645f,transparent 63%),linear-gradient(147deg,#092535,#0b3c43)">
 <div class="relative z-10 flex items-center gap-3 text-3xl font-display font-bold tracking-tight"><img src="/tayka.svg" class="size-10" alt="">Tayka <span class="font-light text-on-inverse/85">GRC</span></div>
 <div class="relative z-10 mb-[22vh]"><p class="text-teal-200 text-xs tracking-[.22em] uppercase font-semibold mb-6">Seguridad de la información</p>
 <p class="text-[clamp(42px,4.2vw,78px)] font-semibold leading-[1.12] text-balance tracking-[-.045em]">Gobierno, riesgos<br>y cumplimiento.</p></div>
 <svg class="absolute bottom-0 left-0 w-full h-[57%]" viewBox="0 0 800 540" preserveAspectRatio="none" aria-hidden="true">
 <polyline v-for="n in 108" :key="n" :points="ridge(n)" fill="none" stroke="#68ebcd" :stroke-opacity="0.6-n*.004" stroke-width=".9"/>
 </svg>
 <p class="relative z-10 flex items-center gap-2 text-on-inverse/85 text-xs"><ShieldCheck :size="17"/> Sistema de gestión de seguridad de la información</p>
 </section>
 <section class="flex items-center justify-center px-7 py-12">
 <div class="min-w-0 w-full max-w-[400px]">
 <div class="mb-3 flex justify-end"><AccessibilityDialog show-label /></div>
 <div class="flex lg:hidden gap-3 items-center text-2xl font-bold mb-14"><img src="/tayka.svg" alt="" width="36">Tayka GRC</div>
 <h1 class="text-3xl font-extrabold tracking-tight text-ink sm:text-4xl">{{ title }}</h1>
 <p class="mt-3 text-[15px] leading-relaxed text-muted">{{ description }}</p>
 <slot />
 </div>
 </section>
</main>
</template>
