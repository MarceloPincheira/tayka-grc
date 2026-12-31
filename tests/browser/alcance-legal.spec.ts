import { expect, test } from '@playwright/test'
import { loginOfficer } from './auth'

test('permite revisar el alcance y las acciones de la obligación sin perder el foco', async ({page}, info) => {
    await loginOfficer(page)
    await page.goto('/controles?tab=legal')
    await page.getByRole('button', { name: 'Agregar obligación' }).click()
    const dialog = page.getByRole('dialog', { name: 'Agregar obligación' })
    const save = dialog.getByRole('button', { name: 'Guardar obligación' })
    await expect(save).toBeInViewport({ ratio: 1, timeout: 2000 })
    const choices = dialog.getByRole('group', {name: 'Empresas a las que aplica'})
    const last = choices.getByRole('checkbox').last()
    await last.focus()
    await page.keyboard.press('Space')
    await expect(last).toBeFocused()
    await expect(last).toBeInViewport({ratio: 1})
    const box = await last.boundingBox()
    expect(box!.y + box!.height).toBeLessThan((await save.boundingBox())!.y)
    if (process.env.WORKSPACE_SNAPSHOTS) await page.screenshot({ path: info.outputPath('nueva-obligacion.png') })
    await dialog.getByRole('button', { name:'Cancelar', exact:true }).click()
    await expect(dialog).toBeHidden()
})
