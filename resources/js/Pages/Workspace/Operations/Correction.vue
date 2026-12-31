<script setup lang="ts">
import { ref } from 'vue'
import { Link } from '@inertiajs/vue3'
import { states, type Failure, type Option } from './types'
import RecordForm from './RecordForm.vue'
import Timeline from './Timeline.vue'
const props = defineProps<{ item: Failure; positions: Option[]; proofs: Option[]; actions: Option[]; atAction?: boolean }>()
const method = ref('why')
const steps = ref(1)
const link = ref(props.item.can?.create ? '' : String(props.actions[0]?.id ?? ''))
</script>
<template>
    <article class="grid gap-3 wrap-anywhere">
        <h3 v-if="!atAction" class="ds-title">{{ item.control }} · {{ item.name }}</h3>
        <p>{{ states[item.state] }}<template v-if="!atAction"> · {{ item.date }} · {{ item.period }}</template></p>
        <p v-if="!atAction">Pasos incumplidos · {{ item.steps.join(' · ') }}</p>
        <a v-if="item.version" :href="'/evidencias/versiones/' + item.version" class="text-brand underline">
            Prueba de origen #{{ item.version }}
        </a>
        <Timeline :events="item.events" />
        <Link v-if="item.action_id && !atAction" :href="'/acciones?id=' + item.action_id" class="font-semibold text-brand">
            Acción #{{ item.action_id }} · Ver responsable y vincular riesgos
        </Link>
        <p v-if="!item.editable" class="text-muted">La gestión de correcciones requiere permiso sobre las acciones.</p>
        <RecordForm v-else-if="!item.action_id" :path="'corregir/' + item.id" label="Asociar corrección">
            <label>
                Acción correctiva
                <select v-model="link" name="action" class="ds-input">
                    <option v-if="item.can?.create" value="">Crear nueva</option>
                    <option v-for="a in actions" :key="a.id" :value="a.id">{{ a.name }}</option>
                </select>
            </label>
            <template v-if="!link">
                <label>
                    Nombre
                    <input class="ds-input" name="name" required maxlength="255" />
                </label>
                <label>
                    Cargo responsable
                    <select name="position" class="ds-input" required>
                        <option v-for="p in positions" :key="p.id" :value="p.id">{{ p.name }}</option>
                    </select>
                </label>
                <label>
                    Plazo
                    <input class="ds-input" name="due" type="date" required />
                </label>
            </template>
        </RecordForm>
        <template v-else-if="atAction">
            <p v-if="!proofs.length" class="text-muted">Se necesita un respaldo vigente de la misma empresa.</p>
            <details
                v-for="mode in ['causa', item.state === 'pending' || item.state === 'reopened' ? 'ejecutar' : 'verificar'].filter(mode => item.can?.[mode])"
                :key="mode"
            >
                <summary class="cursor-pointer font-semibold text-brand">
                    {{
                        mode === 'causa'
                            ? 'Análisis de causa raíz'
                            : mode === 'ejecutar'
                              ? 'Registrar ejecución'
                              : 'Verificar eficacia o reabrir'
                    }}
                </summary>
                <RecordForm :path="mode + '/' + item.action_id" label="Registrar">
                    <template v-if="mode === 'causa'">
                        <label>
                            Método
                            <select class="ds-input" name="method" v-model="method">
                                <option value="why">Cinco porqués</option>
                                <option value="fishbone">Ishikawa</option>
                            </select>
                        </label>
                        <label>
                            Causa confirmada, si corresponde
                            <input class="ds-input" name="confirmed" />
                        </label>
                        <template v-for="i in steps" :key="i">
                            <label>
                                {{ method === 'why' ? 'Pregunta' : 'Categoría' }} {{ i }}
                                <input class="ds-input" name="question" required />
                            </label>
                            <label>
                                Hipótesis {{ i }}
                                <input class="ds-input" name="answer" required />
                            </label>
                        </template>
                        <button class="text-left text-brand sm:col-span-2" type="button" v-if="steps < 20" @click="steps++">
                            + Añadir causa
                        </button>
                    </template>
                    <template v-if="mode === 'verificar'">
                        <label>
                            Criterio comprobado
                            <input class="ds-input" name="criterion" required />
                        </label>
                        <label>
                            Resultado
                            <select name="effective" class="ds-input" required>
                                <option value="">Seleccionar</option>
                                <option v-if="item.can?.close && item.state !== 'effective'" value="yes">Eficaz · cerrar</option>
                                <option value="no">Ineficaz · reabrir</option>
                            </select>
                        </label>
                    </template>
                    <label>
                        Justificación
                        <textarea name="reason" class="ds-input" required />
                    </label>
                    <label>
                        Respaldo vigente
                        <select name="version" class="ds-input" required>
                            <option v-for="p in proofs" :key="p.id" :value="p.id">{{ p.name }}</option>
                        </select>
                    </label>
                </RecordForm>
            </details>
        </template>
    </article>
</template>
