"""Native Media Library selection, saving, removal and no-JS fallback in local WP."""
import json,os,pathlib,shutil
from playwright.sync_api import sync_playwright,expect
from wordpress import log_in
assert os.environ.get('GITHUB_ACTIONS')=='true' and os.environ.get('ECD_INTEGRATION_DISPOSABLE')=='1'
base='http://localhost:8081';checks=[];errors=[];aid=os.environ['ECD_BROWSER_END_ID'].strip()
def check(v,n):
    if not v:raise AssertionError(n)
    checks.append(n)
def submit(page):
    # Save may navigate to the same URL; wait for the new document, not URL matching.
    with page.expect_navigation(wait_until='load'):
        page.locator('#ect-editor button[type=submit]').click()
def login(page):
    log_in(page, base, 'ci-admin', os.environ['ECD_BROWSER_PASSWORD'])
with sync_playwright() as p:
    browser=p.chromium.launch(executable_path=shutil.which('google-chrome') or shutil.which('chromium'),args=['--no-sandbox'])
    ctx=browser.new_context();page=ctx.new_page();page.on('pageerror',lambda e:errors.append(str(e)));page.on('dialog',lambda d:d.accept())
    login(page);check(page.locator('[src*="assets/end-image.js"]').count()==0,'no picker script on Dashboard')
    page.add_init_script("if (!location.hash && new URLSearchParams(location.search).get('page') === 'tickloom-timers') history.replaceState(null, '', location.href + '#tickloom-all');")
    page.goto(base+'/wp-admin/admin.php?page=tickloom-timers');check(page.locator('[src*="assets/end-image.js"]').count()==0,'no picker script on timer list')
    page.goto(base+'/wp-admin/admin.php?page=tickloom-timers&view=new');expect(page.get_by_role('heading',name='Tickloom Countdown Timers',exact=True)).to_be_visible()
    check(page.locator('[src*="assets/end-image.js"]').count()==1,'picker script only once on editor')
    page.locator('#ect-campaign_name').fill('End image browser');page.locator('#ect-deadline').fill('2030-01-01T00:00:05')
    expect(page.locator('input[type=checkbox][name=website_hide_expired]')).to_be_checked()
    page.locator('input[type=checkbox][name=website_hide_expired]').uncheck()
    page.get_by_role('button',name='Choose Image',exact=True).click()
    # Core may initially show Upload files; exercise its visible library tab.
    page.locator('.media-modal .media-router').get_by_role('tab',name='Media Library',exact=True).click()
    # The native modal queries the administrator's Media Library, not a plugin API.
    item=page.locator('.media-modal .attachment[data-id="'+aid+'"]');expect(item).to_be_visible(timeout=20000);item.click()
    page.get_by_role('button',name='Use This Image',exact=True).click()
    expect(page.locator('#ect-expiry_image_id')).to_have_value(aid);check(page.locator('#ect-end-choose').evaluate('(e)=>e===document.activeElement'),'picker returns focus to its trigger')
    submit(page);page.wait_for_url('**edit=**')
    check(page.locator('#ect-expiry_image_id').input_value()==aid,'selected ID persists in real WordPress')
    page.clock.install()
    page.locator('#ect-schedule_mode').select_option('evergreen')
    page.locator('#ect-duration_minutes').fill('1')
    frame=page.frame_locator('[data-preview-stage] iframe:not(.tickloom-preview-pending)')
    preview_image=frame.locator('[data-ecd-preview-end]')
    preview_digits=frame.locator('.ecd-live__digits')
    expect(preview_image).to_have_count(1,timeout=15000)
    expect(preview_image).to_be_hidden()
    expect(preview_digits).to_be_visible()
    page.clock.fast_forward(61000)
    expect(preview_image).to_be_visible()
    expect(preview_digits).to_be_hidden()
    check(preview_image.evaluate('(e)=>e.naturalWidth>1'),'open evergreen preview reveals its selected end image at expiry')
    page.locator('#ect-schedule_mode').select_option('fixed')
    # Nonzero seconds avoid Playwright's strict comparison against minute-normalized input.
    page.locator('#ect-deadline').fill('2001-01-01T00:00:05');submit(page);page.wait_for_url('**status=saved**')
    page.locator('#ect-saved-preview summary').click()
    end_preview=page.locator('#ect-preview').content_frame.locator('main > img')
    expect(end_preview).to_be_visible()
    check(end_preview.evaluate('(e)=>e.naturalWidth>1'),'expired saved preview remains a valid local image')
    page.locator('#ect-expiry_image_id').fill('999999999');submit(page)
    expect(page.locator('#ect-errors')).to_be_visible();check(page.locator('#ect-expiry_image_id').input_value()=='999999999','unavailable attachment shows field error and retains input')
    page.get_by_role('button',name='Remove End Image',exact=True).click();expect(page.locator('#ect-expiry_image_id')).to_have_value('0')
    submit(page);page.wait_for_url('**status=saved**')
    check(page.locator('#ect-expiry_image_id').input_value()=='0','removal persists without deleting Media Library file')
    page.evaluate('window.scrollTo(0, 0)')
    page.evaluate('() => new Promise(resolve => requestAnimationFrame(() => requestAnimationFrame(resolve)))')
    page.screenshot(path=os.environ['RUNNER_TEMP']+'/admin-evidence/end-image.png',full_page=True)
    nojs=browser.new_context(java_script_enabled=False,storage_state=ctx.storage_state());plain=nojs.new_page()
    plain.goto(base+'/wp-admin/admin.php?page=tickloom-timers&view=new');plain.locator('#ect-campaign_name').fill('End image without JS');plain.locator('#ect-deadline').fill('2001-01-01T00:00:05');plain.locator('#ect-expiry_image_id').fill(aid);submit(plain);plain.wait_for_url('**edit=**')
    check(plain.locator('#ect-expiry_image_id').input_value()==aid,'manual attachment ID works without JavaScript')
    check(not errors,'no browser exceptions');browser.close()
pathlib.Path(os.environ['RUNNER_TEMP']+'/admin-evidence/end-image.json').write_text(json.dumps({'checks':checks,'errors':errors},indent=2)+'\n')
print('PASS',len(checks),'native media/end-image browser checks')
