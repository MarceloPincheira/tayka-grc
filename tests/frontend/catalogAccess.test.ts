import { expect, it } from 'vitest'
import { initialCatalogView } from '../../resources/js/Pages/Compliance/Catalog/catalogAccess'

it('abre las pruebas cuando solo hay acceso a benchmarks y respeta la prioridad de la matriz legal', () => {
    const reader = { matrix:false, legal:false, frameworks:false, benchmarks:true, iso:false, manage:false }
    expect(initialCatalogView(reader)).toBe('benchmarks')
    expect(initialCatalogView({...reader,legal:true})).toBe('legal')
    expect(initialCatalogView({...reader,frameworks:true})).toBe('marcos')
    expect(initialCatalogView({...reader,matrix:true})).toBe('cobertura')
    expect(initialCatalogView({...reader,manage:true,frameworks:true,iso:true})).toBe('iso')
})
