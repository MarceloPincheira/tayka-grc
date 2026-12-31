import type { Scope } from '../types'

type ScopeRef = Pick<Scope, 'id' | 'company_id' | 'declaration_id' | 'service' | 'period_from' | 'period_until'>

export function scopeKey(scope: ScopeRef) {
    return scope.declaration_id
        ? JSON.stringify([scope.declaration_id, scope.service, scope.period_from, scope.period_until])
        : String(scope.id)
}

export function pendingCompanies<T extends {id: number}>(
    companies: T[], scope: ScopeRef, scopes: ScopeRef[], decidedScopes: number[],
) {
    const key = scopeKey(scope)
    const decided = new Set(decidedScopes)
    const pending = new Set(scopes
        .filter(item => scopeKey(item) === key && !decided.has(item.id))
        .map(item => item.company_id))
    return companies.filter(company => pending.has(company.id))
}
