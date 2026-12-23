import type { InjectionKey } from 'vue'

export const refreshOperations: InjectionKey<() => Promise<void>> = Symbol('refreshOperations')
