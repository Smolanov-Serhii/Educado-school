import gsap from 'gsap'
import ScrollTrigger from 'gsap/ScrollTrigger.js'
import { DisableScroll, EnableScroll } from '../utils/scroll.js'
import smoothscroll from 'smoothscroll-polyfill'

gsap.registerPlugin(ScrollTrigger)


const initHeaderScroll = () => {
	const header = document.querySelector('.ed-header')

	header && window.addEventListener('scroll', (e) => {
		window.pageYOffset > 200 ? header.classList.add('scroll') : header.classList.remove('scroll')
	})
}

const initLanguageSwitcher = () => {
    const dropdown = document.querySelector('.ed-language-switcher__mobile')
    if (!dropdown) return

    document.addEventListener('click', (event) => {
        if (!dropdown.contains(event.target)) dropdown.open = false
    })
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && dropdown.open) {
            dropdown.open = false
            dropdown.querySelector('summary').focus()
        }
    })
    dropdown.addEventListener('focusout', (event) => {
        if (event.relatedTarget && !dropdown.contains(event.relatedTarget)) dropdown.open = false
    })
    window.matchMedia('(max-width: 767px)').addEventListener('change', () => {
        dropdown.open = false
    })
}

const initUtmButton = () => {
	if($('.utm-init').length){
		$(".utm-init").click(function() {
			var $utmcontent = $(".utm-init").data('theme');
			$('input#utm-input').val($utmcontent);
			$('input#utm-input').attr('value',$utmcontent)
		});
	}
}

const initHeaderMenuToggle = () => {
	const header = document.querySelector('.ed-header')
	const toggle = document.querySelector('.ed-header-burger')
	const menu = header && header.querySelector('.ed-menu')
	if (!header || !toggle || !menu) return () => {}

	// The promo can wrap, load an image, or change with the selected language.
	const syncMenuOffset = () => {
		header.style.setProperty('--ed-menu-top', Math.max(0, header.getBoundingClientRect().bottom) + 'px')
	}
	const setOpen = (open) => {
		header.classList.toggle('--menu-open', open)
		toggle.setAttribute('aria-expanded', String(open))
		menu.setAttribute('aria-hidden', String(!open))
		menu.inert = !open
		if (open) {
			menu.scrollTop = 0
			header.querySelectorAll('details[open]').forEach(dropdown => { dropdown.open = false })
			DisableScroll()
			syncMenuOffset()
		} else if (!document.querySelector('.popup.open')) {
			EnableScroll()
		}
	}
	const closeMenu = () => setOpen(false)
	syncMenuOffset()
	if ('ResizeObserver' in window) new ResizeObserver(syncMenuOffset).observe(header)
	window.addEventListener('resize', syncMenuOffset, { passive: true })
	window.visualViewport?.addEventListener('resize', syncMenuOffset, { passive: true })
	toggle.addEventListener('click', () => setOpen(!header.classList.contains('--menu-open')))
	document.addEventListener('keydown', (event) => {
		if (event.key === 'Escape' && header.classList.contains('--menu-open')) {
			closeMenu()
			toggle.focus()
		}
	})
	menu.addEventListener('click', (event) => {
		if (event.target.closest('a[href]')) closeMenu()
	})
	header.querySelectorAll('.callpopup').forEach(button => button.addEventListener('click', closeMenu))
	window.matchMedia('(max-width: 1080px)').addEventListener('change', closeMenu)
	return closeMenu
}

const initHeaderMenu = (closeMenu) => {
	const header = document.querySelector('.ed-header')
	const items = document.querySelectorAll('.ed-header-menu a.scroll-lnk, .ed-menu a.scroll-lnk')

	items && items.length && items.forEach(item => {

		$(".subitem-list__item" ).on( "click", function() {
			let NeedElem = $(this).find('a').data('lnk');
			$('' + NeedElem + '').trigger( "click" );
		} );
		const block = item.getAttribute('href')
		const el = document.querySelector(block)
		

		item.addEventListener('click', (e) => {
			e.preventDefault();
			closeMenu()
			if (el) {
				const offset = el.offsetTop + el.closest('section').offsetTop

				window.scroll({ top: offset - header.offsetHeight, left: 0, behavior: 'smooth' });
			}
		})
	})
}



export const initHeader = () => {

	smoothscroll.polyfill()
	initLanguageSwitcher()

	initHeaderScroll()

	const closeMenu = initHeaderMenuToggle()

	initHeaderMenu(closeMenu)

	initUtmButton()

}



