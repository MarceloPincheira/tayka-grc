import { expect, it } from 'vitest'
import { allowedCompanies } from '../../resources/js/Pages/Workspace/scopedPermissions'

it('distingue el alta, la edición y la reasignación por empresa y tipo de ficha', () => {
    const rights = { 'assets.create': [1], 'services.create': [2], 'assets.reassign': [3,4] }
    expect(allowedCompanies([4],rights,'assets.create')).toEqual([4,1])
    expect(allowedCompanies([4],rights,'assets.reassign')).toEqual([4,3])
    expect(allowedCompanies([],rights,'assets.update')).toEqual([])
    expect(allowedCompanies([4],undefined,'assets.create')).toEqual([4])
})
