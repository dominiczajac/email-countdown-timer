"""Actual WordPress editor/HTTP checks. Fixed loopback-only disposable target."""
import json
import os
from pathlib import Path
import re
import shutil
import subprocess
import sys
from playwright.sync_api import sync_playwright, expect
from live import verify_live

sys.path.insert(0, str(Path(__file__).resolve().parents[1] / 'browser'))
from wordpress import log_in

assert os.environ.get('GITHUB_ACTIONS') == 'true'
assert os.environ.get('ECD_INTEGRATION_DISPOSABLE') == '1'
base = 'http://localhost:8093'
evidence = Path(os.environ['ECD_BLOCK_EVIDENCE'])
wpdir = Path(os.environ['ECD_BLOCK_WP_PATH']).resolve()
assert wpdir.is_relative_to(Path(os.environ['RUNNER_TEMP']).resolve())
post_id = int(os.environ['ECD_BLOCK_POST_ID'])
checks, errors, requests = [], [], []
complete = False

def check(value, name):
    if not value:
        raise AssertionError(name)
    checks.append(name)

def wp(*args):
    return subprocess.check_output(['wp', '--path=' + str(wpdir), '--no-color', *args], text=True).strip()

def block_frame(page):
    for frame in page.frames:
        if frame.locator('.wp-block-easy-countdown-timer').count():
            return frame
    raise AssertionError('No rendered native block in the editor or its iframe')

def open_editor(page, target=post_id):
    page.goto(base + '/wp-admin/post.php?post=' + str(target) + '&action=edit')
    page.wait_for_function("window.wp && wp.blocks && wp.blocks.getBlockType('easy-countdown/timer') && wp.data.select('core/editor').getCurrentPostId()")
    # Wait for the real, permission-checked inline bootstrap. Never inject test settings.
    try:
        page.wait_for_function("window.emailCountdownTimerBlock")
    except Exception:
        page.screenshot(path=str(evidence/'editor-settings-failure.png'), full_page=True)
        (evidence/'editor-settings-failure.json').write_text(json.dumps({
            'bootstrap_contains_our_key': 'emailCountdownTimerBlock' in page.content(),
            'store_keys': page.evaluate("Object.keys(wp.data.select('core/block-editor').getSettings())"),
            'page_errors': errors
        }, indent=2))
        raise
    page.wait_for_function("""() => document.querySelector('.block-editor-block-list__layout') || Array.from(document.querySelectorAll('iframe')).some(f=>f.contentDocument && f.contentDocument.querySelector('.block-editor-block-list__layout'))""")
    page.evaluate("wp.data.dispatch('core/edit-post').openGeneralSidebar('edit-post/block')")

def insert(page, attributes):
    return page.evaluate("""(attrs) => {
        const block=wp.blocks.createBlock('easy-countdown/timer', attrs);
        wp.data.dispatch('core/block-editor').insertBlock(block);
        return block.clientId;
    }""", attributes)

def select_timer_with_keyboard(page, block_id, timer_id, label=None):
    label = label or page.evaluate('(id)=>window.emailCountdownTimerBlock.timers.find(t=>t.value===id)?.label || id', timer_id)
    combo = page.get_by_role('combobox', name='Timer', exact=True).first
    try:
        # Focus in a separate gesture. Core 6.4 need not reopen a collapsed,
        # already-focused field on click; typing opens its actual result list.
        combo.click()
        expect(combo).to_be_focused()
        combo.fill(label)
        expect(combo).to_have_value(label)
        expect(combo).to_have_attribute('aria-expanded', 'true')
        # Other sidebar fields contain native <option> elements too. Inspect
        # the timer's expanded listbox, rather than every option in the page.
        menu = page.get_by_role('listbox')
        expect(menu).to_be_visible()
        expect(menu.get_by_role('option')).to_have_count(1)
        option = menu.get_by_role('option', name=label, exact=True)
        expect(option).to_be_visible()
        combo.press('ArrowDown')
        expect(combo).to_be_focused()
        # The active suggestion is also controlled state, separate from the
        # filtered menu. Enter must target its actual committed active item.
        expect(combo).to_have_attribute('aria-activedescendant', option.get_attribute('id'))
        combo.press('Enter')
        page.wait_for_function("(args)=>wp.data.select('core/block-editor').getBlock(args.id).attributes.timerId===args.timer", arg={'id':block_id,'timer':timer_id})
    except Exception:
        (evidence / 'timer-selection-failure.json').write_text(json.dumps({
            'expected': timer_id,
            'input': combo.evaluate('(e)=>({value:e.value,expanded:e.getAttribute("aria-expanded"),active:e.getAttribute("aria-activedescendant"),focused:e===document.activeElement})'),
            'options': page.get_by_role('listbox').get_by_role('option').evaluate_all('(nodes)=>nodes.map(e=>({id:e.id,text:e.textContent,selected:e.getAttribute("aria-selected")}))'),
            'attributes': page.evaluate("(id)=>wp.data.select('core/block-editor').getBlock(id).attributes", block_id),
        }, indent=2))
        page.screenshot(path=str(evidence / 'timer-selection-failure.png'), full_page=True)
        raise

original = wp('option', 'get', 'easy_countdown_timers', '--format=json')
try:
    with sync_playwright() as p:
        executable = shutil.which('google-chrome') or shutil.which('chromium')
        assert executable, 'A real installed Chromium binary is required'
        browser = p.chromium.launch(executable_path=executable, args=['--no-sandbox'])
        context = browser.new_context(viewport={'width':1440,'height':1000}, reduced_motion='no-preference')
        page = context.new_page()
        # Core hydrates preferences asynchronously and can show this guide after
        # the canvas is ready. Handle it whenever it blocks a real action; core
        # background traffic makes global networkidle unsuitable for the editor.
        # Use its actual Close control. Other dialogs and all block assertions
        # retain their normal actionability checks.
        page.add_locator_handler(page.locator('.edit-post-welcome-guide'),
            lambda guide: guide.get_by_role('button', name=re.compile('^Close', re.I)).click())
        page.on('pageerror', lambda error: errors.append(str(error)))
        page.on('request', lambda request: requests.append(request.url))
        page.on('dialog', lambda dialog: dialog.accept() if dialog.type == 'beforeunload' else dialog.dismiss())
        log_in(page, base, 'ci-admin', os.environ['ECD_BLOCK_PASSWORD'])
        check(page.locator('script[src*="assets/block-editor.js"]').count()==0,'block editor code absent on dashboard')
        open_editor(page)
        data = page.evaluate("window.emailCountdownTimerBlock")
        check(sorted(x['value'] for x in data['timers']) == ['gutenberg-a','gutenberg-b'], 'native editor receives actual saved IDs')
        check(all(set(x)=={'value','label'} for x in data['timers']), 'no raw campaign fields passed into choices')
        check(page.evaluate("wp.blocks.getBlockType('easy-countdown/timer').apiVersion") == 3, 'client registered with API 3')
        first = insert(page, {})
        page.wait_for_function("""() => Array.from(document.querySelectorAll('iframe')).some(f=>f.contentDocument && f.contentDocument.querySelector('.wp-block-easy-countdown-timer')) || document.querySelector('.wp-block-easy-countdown-timer')""")
        frame = block_frame(page)
        # Empty state -> create in another tab -> explicit authenticated refresh.
        # Keep the native editor mounted and preserve all block attributes.
        wp('option', 'update', 'easy_countdown_timers', '{}', '--format=json')
        page.get_by_role('button', name='Refresh campaigns', exact=True).click()
        expect(frame.get_by_text('No campaigns yet', exact=True)).to_be_visible()
        check(page.evaluate("(id)=>!wp.data.select('core/block-editor').getBlock(id).attributes.timerId", first), 'empty catalog refresh does not select or change a block timer')
        with context.expect_page() as created:
            frame.get_by_role('link', name='Create a campaign (new tab)', exact=True).click()
        campaign = created.value
        campaign.locator('#ect-quick-name').fill('New block timer')
        campaign.locator('#ect-quick-deadline').fill('2035-12-31T23:59:59')
        campaign.locator('#ect-quick-preset').select_option('warm')
        campaign.get_by_role('button', name='Create timer', exact=True).click()
        expect(campaign.get_by_text('Timer saved.', exact=True)).to_be_visible()
        check(campaign.locator('#ect-dc').input_value() == '#9A3412', 'block empty-state action opens working Quick Create with server presets')
        new_timer_id=campaign.locator('#ect-timer_id').input_value()
        campaign.close()
        page.bring_to_front()
        page.get_by_role('button', name='Refresh campaigns', exact=True).click()
        expect(frame.get_by_text('Campaign list updated.', exact=True)).to_be_visible()
        select_timer_with_keyboard(page, first, new_timer_id, 'New block timer')
        check(True, 'newly created campaign becomes selectable without editor reload')
        wp('option', 'update', 'easy_countdown_timers', original, '--format=json')
        page.get_by_role('button', name='Refresh campaigns', exact=True).click()
        expect(frame.get_by_text('This timer is no longer in the saved list.', exact=False)).to_be_visible()
        check(page.evaluate("([id,timer])=>wp.data.select('core/block-editor').getBlock(id).attributes.timerId===timer", [first,new_timer_id]), 'removed campaign is reported without silently rewriting the saved reference')
        page.evaluate("(id)=>wp.data.dispatch('core/block-editor').updateBlockAttributes(id,{timerId:''})", first)
        page.wait_for_function("(id)=>wp.data.select('core/block-editor').getBlock(id).attributes.timerId===''", arg=first)
        combo = page.get_by_role('combobox', name='Timer', exact=True).first
        expect(combo).to_have_value('')
        select_timer_with_keyboard(page, first, 'gutenberg-a')
        check(True, 'select existing timer with keyboard in native ComboboxControl')
        preview = frame.locator('.wp-block-easy-countdown-timer iframe').first
        expect(preview).to_be_visible()
        live=preview.content_frame.locator('#ect-frame-canvas');expect(live).to_be_visible()
        expect(preview.content_frame.locator('button')).to_have_count(0)
        expect(page.get_by_role('button', name='Pause preview')).to_have_count(0)
        left=int(live.get_attribute('data-remaining'));page.wait_for_timeout(2100)
        check(int(live.get_attribute('data-remaining'))<left,'native block preview counts locally')
        page.wait_for_timeout(8500)
        check(not page.get_by_text('The countdown preview could not load.',exact=False).count(),'status messages reach the correct editor canvas window without a false timeout')
        check(frame.locator('.wp-block-easy-countdown-timer button').count()==0,'canvas has no refresh actions')
        check('Static editor preview' not in frame.locator('.wp-block-easy-countdown-timer').inner_text(),'canvas has no static-preview explanation')
        page.get_by_role('button',name='Refresh preview',exact=True).click()
        expect(preview.content_frame.locator('#ect-frame-canvas')).to_be_visible()
        expect(page.get_by_label('Alignment', exact=True)).to_be_visible()
        page.get_by_label('Alignment', exact=True).select_option('center')
        page.wait_for_function("(id)=>wp.data.select('core/block-editor').getBlock(id).attributes.alignment==='center'", arg=first)
        check(True,'sidebar alignment updates block attributes')
        link=page.get_by_role('link',name='Open timer settings (new tab)',exact=True)
        expect(link).to_be_visible()
        check('edit=gutenberg-a' in link.get_attribute('href') and link.get_attribute('rel')=='noopener noreferrer','administrator settings link scoped and safely opens another tab')
        before=len([x for x in requests if 'ecd_action=render' in x])
        page.wait_for_timeout(1200)
        check(len([x for x in requests if 'ecd_action=render' in x])==before,'no periodic preview polling in observation window')
        check(not any(('mode=anim' in x or 'mode=email' in x) for x in requests if 'ecd_action=render' in x),'no animated request from editor')
        page.screenshot(path=str(evidence/'editor-selected.png'), full_page=True)
        page.set_viewport_size({'width':390,'height':844})
        # Responsive mode can close the desktop sidebar after the viewport call
        # returns. Wait for Core's mode, then request the Block panel explicitly.
        page.wait_for_function("!wp.data.select('core/viewport').isViewportMatch('medium')")
        page.evaluate("wp.data.dispatch('core/edit-post').openGeneralSidebar('edit-post/block')")
        picker = page.get_by_role('combobox', name='Timer', exact=True).first
        expect(picker).to_be_visible()
        bounds = picker.bounding_box()
        check(bounds is not None and bounds['x'] >= 0 and bounds['x'] + bounds['width'] <= 391, 'sidebar timer picker fits the narrow editor viewport')
        select_timer_with_keyboard(page, first, 'gutenberg-b')
        select_timer_with_keyboard(page, first, 'gutenberg-a')
        check(True, 'narrow editor keyboard selection preserves focus and stores the chosen ID')
        page.screenshot(path=str(evidence/'editor-picker-narrow.png'), full_page=True)
        page.set_viewport_size({'width':1440,'height':1000})
        page.wait_for_function("""() => Array.from(document.querySelectorAll('iframe')).some(f=>f.contentDocument && f.contentDocument.querySelector('.wp-block-easy-countdown-timer')) || document.querySelector('.wp-block-easy-countdown-timer')""")
        frame = block_frame(page)
        second=insert(page,{'timerId':'gutenberg-b','alignment':'right'})
        insert(page,{})
        page.evaluate("async()=>{await wp.data.dispatch('core/editor').savePost();}")
        page.wait_for_function("!wp.data.select('core/editor').isSavingPost() && !wp.data.select('core/editor').isEditedPostDirty()")
        content=wp('post','get',str(post_id),'--field=post_content')
        check(content.count('wp:easy-countdown/timer')==3 and 'gutenberg-a' in content and 'gutenberg-b' in content,'core saves multiple dynamic blocks')
        check('<img' not in content and '2035' not in content and 'Gutenberg campaign A' not in content,'saved post has references, not copied image/configuration')
        open_editor(page)
        page.wait_for_function("wp.data.select('core/block-editor').getBlocks().filter(b=>b.name==='easy-countdown/timer').length===3")
        blocks=page.evaluate("wp.data.select('core/block-editor').getBlocks().filter(b=>b.name==='easy-countdown/timer').map(b=>({attrs:b.attributes,valid:b.isValid}))")
        check(all(b['valid'] for b in blocks),'reopen has no invalid block')
        check(blocks[0]['attrs']['timerId']=='gutenberg-a' and blocks[0]['attrs']['alignment']=='center','selection and alignment survive reopen')
        check(blocks[1]['attrs']['timerId']=='gutenberg-b' and blocks[1]['attrs']['alignment']=='right','right alignment survives reopen')
        check(json.loads(wp('option','get','easy_countdown_timers','--format=json'))==json.loads(original),'block edits do not mutate saved campaigns')
        # New anonymous context: no administrator cookie, actual frontend image fetches.
        anon=browser.new_context(viewport={'width':1280,'height':900})
        front=anon.new_page()
        front_requests=[]
        front.on('request',lambda request:front_requests.append(request.url))
        response = front.goto(base+'/?p='+str(post_id))
        check(response.headers.get('x-ect-test-sapi') == 'fpm-fcgi' and response.headers.get('x-ect-test-gd') == 'yes', 'actual PHP-FPM and GD confirmed over HTTP')
        check(response.headers.get('x-ect-test-opcache') == 'on', 'OPcache remains enabled in the tested PHP-FPM process')
        expected_jit = os.environ['ECD_BLOCK_JIT']
        check(response.headers.get('x-ect-test-jit') == expected_jit, 'configured JIT mode confirmed in actual FPM: ' + expected_jit)
        check(response.headers.get('x-ect-test-jit-active') == ('on' if expected_jit == '1235' else 'off'), 'actual JIT activation matches the experimental cell')
        (evidence/'http-environment.json').write_text(json.dumps({key:value for key,value in response.headers.items() if key.startswith('x-ect-test-')},indent=2))
        imgs=front.locator('.wp-block-easy-countdown-timer img')
        expect(imgs).to_have_count(2)
        for image in imgs.all():
            expect(image).to_have_js_property('complete',True)
            check(image.evaluate('(img)=>img.naturalWidth>1'),'anonymous block image renders')
            check(image.get_attribute('width') and image.get_attribute('height') and 'aspect-ratio:' in image.get_attribute('style'),'frontend reserves measured space')
        check(len(set(imgs.evaluate_all('(xs)=>xs.map(x=>x.id)')))==2,'multiple block images have unique IDs')
        check(imgs.first.get_attribute('alt')=='Gutenberg campaign A','frontend uses saved alternative text')
        check(front.locator('.wp-block-easy-countdown-timer').first.evaluate('(el)=>getComputedStyle(el).justifyContent')=='center','frontend centered alignment')
        # Chrome 158 exposes flex-end as flow-end in computed styles. Check the
        # actual alignment of the saved timer image with room to move instead.
        right_timer = front.get_by_role('img', name='Gutenberg campaign B', exact=True)
        check(right_timer.evaluate('''image => {
            const bounds = image.getBoundingClientRect();
            const block = image.closest('.wp-block-easy-countdown-timer').getBoundingClientRect();
            return block.width > bounds.width + 1 && Math.abs(block.right - bounds.right) < 1;
        }'''), 'frontend right alignment')
        check(not any('block-editor.js' in x for x in front_requests),'new editor JS never loaded by frontend')
        for width in [320,768]:
            front.set_viewport_size({'width':width,'height':900})
            check(imgs.first.evaluate('(el)=>el.getBoundingClientRect().width<=el.parentElement.getBoundingClientRect().width+1'),'image fits narrow container '+str(width))
        front.screenshot(path=str(evidence/'frontend-narrow.png'),full_page=True)
        # Delay all image downloads and compare the actual block boxes before/after.
        measured=anon.new_page()
        captured=[]
        def delay(route):
            route.request  # The fixture remains an actual WordPress endpoint, not a substitute image.
            import time
            time.sleep(0.3)
            captured.append(measured.locator('.wp-block-easy-countdown-timer').evaluate_all('(xs)=>xs.map(x=>({top:x.getBoundingClientRect().top,height:x.getBoundingClientRect().height}))'))
            route.continue_()
        measured.route('**/*ecd_action=render*',delay)
        measured.goto(base+'/?p='+str(post_id),wait_until='networkidle')
        after=measured.locator('.wp-block-easy-countdown-timer').evaluate_all('(xs)=>xs.map(x=>({top:x.getBoundingClientRect().top,height:x.getBoundingClientRect().height}))')
        check(bool(captured) and len(captured[0]) == 2 and len(after) == 2 and all(abs(x['height']-y['height'])<1 and abs(x['top']-y['top'])<1 for x,y in zip(captured[0],after)),'delayed image does not move tested block boxes')
        # Known benign fixture removal, not probing private media or production.
        wp('option','patch','delete','easy_countdown_timers','gutenberg-a')
        front.reload()
        expect(front.locator('.wp-block-easy-countdown-timer img')).to_have_count(1)
        check(front.locator('.wp-block-easy-countdown-timer img').get_attribute('alt')=='Gutenberg campaign B','deleted campaign disappears without affecting other block')
        open_editor(page)
        frame=block_frame(page)
        expect(frame.get_by_text('This timer is no longer in the saved list.',exact=False)).to_be_visible()
        check(True,'missing saved timer shows editor warning')
        verify_live(page, browser, wp, base, evidence, check, open_editor, insert)
        check(not errors,'no uncaught editor JavaScript errors')
        complete = True
        browser.close()
finally:
    wp('option','update','easy_countdown_timers',original,'--format=json')
    (evidence/'browser.json').write_text(json.dumps({'checks':checks,'count':len(checks),'page_errors':errors,'theme':os.environ.get('ECD_BLOCK_THEME'),'wordpress':os.environ.get('ECD_WORDPRESS_VERSION'),'complete':complete,'jit':os.environ.get('ECD_BLOCK_JIT')},indent=2)+'\n')
print('GUTENBERG BROWSER PASS:',len(checks),'checks')
