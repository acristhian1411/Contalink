<script>

    // import {logout} from '../../services/authservice.js'
	import {Home,BoxesIcon, ExitIcon, ConfigIcon, FinanceIcon, LocationIcon, UserIcon, ReportIcon, ProductIcon, PeopleIcon} from '@components/Icons/';
	import { router } from '@inertiajs/svelte';
    import DropdownMenu from './DropdownMenu.svelte';
	import {locationItems,configItems,adminItems,userItems,reportsItems, productsItems, personsItems} from './MenuItems.js';
	import { sidebarOpen } from './sidebar.js';
	import { onMount } from 'svelte';
	export let user;

	let isOpen

	onMount(() => {
		const unsubscribe = sidebarOpen.subscribe(value => {
			isOpen = value;
		});
		const handleKeydown = (event) => {
			if (event.key === 'Escape' && isOpen && window.matchMedia('(max-width: 639px)').matches) {
				closeSidebar(true);
			}
		};
		window.addEventListener('keydown', handleKeydown);

		return () => {
			unsubscribe();
			window.removeEventListener('keydown', handleKeydown);
		};
	});

	function goTo(route){
		router.visit(route);
		if (window.matchMedia('(max-width: 639px)').matches) sidebarOpen.set(false);
	}

	function logout() {
		router.post('/logout');
		if (window.matchMedia('(max-width: 639px)').matches) sidebarOpen.set(false);
		// router.visit('/');
	}

	function closeSidebar(returnFocus = false) {
		sidebarOpen.set(false);
		if (returnFocus) document.querySelector('[data-testid="sidebar-toggle"]')?.focus();
	}

	function closeOnMobile() {
		if (window.matchMedia('(max-width: 639px)').matches) {
			sidebarOpen.set(false);
		}
	}

</script>
{#if isOpen}
	<button
		class="fixed inset-0 z-30 bg-black/40 sm:hidden"
		type="button"
		aria-label="Cerrar navegación"
		data-testid="sidebar-backdrop"
		on:click={() => closeSidebar(true)}
	></button>
{/if}
<aside
	id="logo-sidebar"
	class={`fixed left-0 top-16 z-40 h-[calc(100dvh-4rem)] w-64 border-r border-gray-200 bg-white pt-4 transition-transform dark:border-gray-700 dark:bg-gray-800 sm:top-0 sm:h-screen sm:pt-20 ${
		isOpen ? 'translate-x-0' : '-translate-x-full'
	  }`}
	aria-label="Sidebar"
	aria-hidden={!isOpen}
	inert={!isOpen}
>
	<div class="h-full overflow-y-auto bg-white px-3 pb-4 dark:bg-gray-800">
		<ul class="space-y-2 font-medium">
			<li>
				<button
					on:click={()=>goTo("/")}
					type="button"
					class="group flex min-h-11 w-full items-center rounded-lg p-2 text-left text-gray-900 hover:bg-gray-100 dark:text-white dark:hover:bg-gray-700"
				>
					<Home/>
					<span class="ml-3">Inicio</span>
				</button>
			</li>
			{#if user != undefined && user.permissions != undefined && user.permissions.includes('locations.index')}
				<DropdownMenu title="Ubicaciones" items={locationItems(user)} onNavigate={closeOnMobile}>
					<LocationIcon 
						className="h-5 w-5 flex-shrink-0 text-gray-500 transition duration-75 group-hover:text-gray-900 dark:text-gray-400 dark:group-hover:text-white" 
					/>
				</DropdownMenu>
			{/if}
			{#if user != undefined && user.permissions != undefined && user.permissions.includes('configuration.index')}
				<DropdownMenu title="Configuraciones generales" items={configItems(user)} onNavigate={closeOnMobile}>
					<ConfigIcon 
						className="h-5 w-5 flex-shrink-0 text-gray-500 transition duration-75 group-hover:text-gray-900 dark:text-gray-400 dark:group-hover:text-white" 
					/>
				</DropdownMenu>
			{/if}
			{#if user != undefined && user.permissions != undefined && user.permissions.includes('products.sidebar')}
				<DropdownMenu title="Productos" 
				items={productsItems(user)}
				onNavigate={closeOnMobile}>
				<ProductIcon 
					className="h-5 w-5 flex-shrink-0 text-gray-500 transition duration-75 group-hover:text-gray-900 dark:text-gray-400 dark:group-hover:text-white" 
				/>
				</DropdownMenu>
			{/if}
			{#if user != undefined && user.permissions != undefined && user.permissions.includes('administration.index')}
				<DropdownMenu title="Administración" items={adminItems(user)} onNavigate={closeOnMobile}>
					<FinanceIcon 
						className="h-5 w-5 flex-shrink-0 text-gray-500 transition duration-75 group-hover:text-gray-900 dark:text-gray-400 dark:group-hover:text-white" 
					/>
				</DropdownMenu>
			{/if}
			{#if user != undefined && user.permissions != undefined && user.permissions.includes('persons.index')}
				<DropdownMenu title="Personas" items={personsItems(user)} onNavigate={closeOnMobile}>
					<PeopleIcon 
						className="h-5 w-5 flex-shrink-0 text-gray-500 transition duration-75 group-hover:text-gray-900 dark:text-gray-400 dark:group-hover:text-white" 
					/>
				</DropdownMenu>
			{/if}
			{#if user != undefined && user.permissions != undefined && user.permissions.includes('reports.index')}
				<DropdownMenu title="Reportes" items={reportsItems(user)} onNavigate={closeOnMobile}>
					<ReportIcon 
						className="h-5 w-5 flex-shrink-0 text-gray-500 transition duration-75 group-hover:text-gray-900 dark:text-gray-400 dark:group-hover:text-white" 
					/>
				</DropdownMenu>
			{/if}
			{#if user != undefined && user.permissions != undefined && user.permissions.includes('users.index')}
				<DropdownMenu title="Usuarios" items={userItems(user)} onNavigate={closeOnMobile}>
					<UserIcon 
						className="h-5 w-5 flex-shrink-0 text-gray-500 transition duration-75 group-hover:text-gray-900 dark:text-gray-400 dark:group-hover:text-white" 
					/>
				</DropdownMenu>
			{/if}
			<li>
				<button
					on:click={()=>logout()}
					type="button"
					class="group flex min-h-11 w-full items-center rounded-lg p-2 text-left text-gray-900 hover:bg-gray-100 dark:text-white dark:hover:bg-gray-700"
				>
					<ExitIcon/>
					<span class="ml-3 flex-1 whitespace-nowrap">Cerrar sesión</span>
				</button>
			</li>
			
		</ul>
	</div>
</aside>
