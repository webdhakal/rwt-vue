<script setup>
import { ref } from "vue";
import { Link, usePage } from "@inertiajs/vue3";
import {
  PhGauge,
  PhCalendarCheck,
  PhCalendar,
  PhProjectorScreenChart,
  PhNewspaper,
  PhAirplaneTakeoff,
  PhUsersFour,
  PhUsers,
  PhGear,
  PhUsersThree,
  PhShoppingCart,
  PhPercent,
  PhUser,
  PhArticle,
  PhShoppingBag,
  PhCreditCard,
  PhAddressBook,
  PhAddressBookTabs,
  PhMapPin,
  PhBrandy,
  PhCodaLogo,
  PhBrowsers,
  PhBookOpen,
} from "@phosphor-icons/vue";
import MenuItem from "@/Components/MenuItem.vue";
import SubMenuItem from "@/Components/SubMenuItem.vue";
import { props } from "lodash/fp";
const page = usePage();

const isSuperAdmin = page.props.auth.role === "superadmin";
const isManager = page.props.auth.role === "manager";
const isDeliveryMan = page.props.auth.role === "delivery_man";

const openMenus = ref({
  products: false,
  orders: false,
  users: false,
  settings: false,
});
function toggleMenu(name) {
  // iterate through openMenus
  for (let key in openMenus.value) {
    if (key !== name) {
      // set the value of the key to false
      openMenus.value[key] = false;
    }
  }
  openMenus.value[name] = !openMenus.value[name];
}
const isActive = (route, parent = null) => {
  // Extract the route path
  const routeUrl = new URL(route);
  const routeRelativePath = routeUrl.pathname;
  const routeQueryString = routeUrl.search?.replace("?", "");

  // Extract the current url path
  const [pagePath, pageQueryString] = page.url.split("?");

  let baseUrlMatched = routeRelativePath === pagePath;

  let fullUrlMatched =
    baseUrlMatched && (pageQueryString ?? "").includes(routeQueryString ?? "");

  // If the base URL matches and a parent is provided, set the parent menu to open
  if (baseUrlMatched && parent) {
    openMenus.value[parent] = true;
  }

  // Return true if both the URL and query string match, otherwise just the base URL match
  return fullUrlMatched;
};
</script>

<template>
  <nav
    class="sidebar fixed top-0 bottom-0 z-40 flex-none w-[260px] border-r border-black/10 transition-all duration-300"
  >
    <div class="bg-white h-full" ref="scrollContainerRef">
      <div class="flex px-2 pb-4">
        <Link
          title="Medisafe Supply"
          :href="route('dashboard')"
          class="main-logo flex-1 w-full"
        >
          <img
            class="w-56 p-4"
            src="/assets/images/medisafe_logo.webp"
            alt="Medisafe Supply logo"
          />
        </Link>
      </div>
      <ul
        class="relative h-[calc(100vh-58px)] flex flex-col gap-1 overflow-y-auto overflow-x-hidden p-4 py-0 text-md"
      >
        <MenuItem
          v-if="isSuperAdmin"
          :href="route('dashboard')"
          :active="isActive(route('dashboard'))"
          name="Dashboard"
        >
          <PhGauge class="size-5" :size="32" weight="bold" />
        </MenuItem>

        <MenuItem
          v-if="isSuperAdmin"
          :active="openMenus.users"
          href="#"
          name="Users"
          :is_submenu="true"
          :open="openMenus.users"
          @toggle="toggleMenu('users')"
        >
          <PhUsers weight="bold" class="size-5" :size="32" />
          <template #submenu>
            <SubMenuItem
              :href="route('admin.internal-users.index')"
              :active="isActive(route('admin.internal-users.index'), 'users')"
              name="Medisafe Users"
            />

            <SubMenuItem
              :href="route('admin.registered-users.index')"
              :active="isActive(route('admin.registered-users.index'), 'users')"
              name="Registered Users"
            />
          </template>
        </MenuItem>

        <MenuItem
          v-if="isSuperAdmin"
          :href="route('admin.companies.index')"
          :active="isActive(route('admin.companies.index'), 'companies')"
          name="Credit Accounts"
        >
          <PhCreditCard weight="bold" class="size-5" :size="32" />
        </MenuItem>

        <!-- <MenuItem v-if="isSuperAdmin" :href="route('admin.brands.index')"
          :active="isActive(route('admin.brands.index'), 'brands')" name="Brands">
        <PhCodaLogo weight="bold" class="size-5" :size="32" />
        </MenuItem> -->

        <MenuItem
          v-if="isSuperAdmin || isManager"
          :active="openMenus.products"
          href="#"
          name="Products"
          :is_submenu="true"
          :open="openMenus.products"
          @toggle="toggleMenu('products')"
        >
          <PhShoppingBag weight="bold" class="size-5" :size="32" />
          <template #submenu>
            <SubMenuItem
              :href="route('admin.products.index')"
              :active="isActive(route('admin.products.index'), 'products')"
              name="All Products"
            />
            <SubMenuItem
              :href="route('admin.categories.index')"
              :active="isActive(route('admin.categories.index'), 'products')"
              name="Categories"
            />
            <SubMenuItem
              :href="route('admin.stock-levels.index')"
              :active="isActive(route('admin.stock-levels.index'), 'products')"
              name="Stock Levels"
            />
            <SubMenuItem
              :href="route('admin.product-attributes.index')"
              :active="isActive(route('admin.product-attributes.index'), 'products')"
              name="Attributes"
            />
            <SubMenuItem
              :href="route('admin.product-reviews.index')"
              :active="isActive(route('admin.product-reviews.index'), 'products')"
              name="Reviews"
            />
          </template>
        </MenuItem>

        <MenuItem
          v-if="!isDeliveryMan"
          :active="openMenus.orders"
          href="#"
          name="Orders"
          :is_submenu="true"
          :open="openMenus.orders"
          @toggle="toggleMenu('orders')"
        >
          <PhShoppingCart weight="bold" class="size-5" :size="32" />
          <template #submenu>
            <SubMenuItem
              :href="route('admin.orders.index', { period: 'today' })"
              :active="
                isActive(route('admin.orders.index', { period: 'today' }), 'orders')
              "
              name="Today Orders"
            />
            <SubMenuItem
              :href="route('admin.orders.index')"
              :active="isActive(route('admin.orders.index'), 'orders')"
              name="All Orders"
            />
          </template>
        </MenuItem>

        <MenuItem
          v-if="isDeliveryMan"
          :href="route('admin.orders.index')"
          :active="isActive(route('admin.orders.index'))"
          name="Orders"
        >
          <PhShoppingCart weight="bold" class="size-5" :size="32" />
        </MenuItem>

        <MenuItem
          v-if="isSuperAdmin || isManager"
          :href="route('admin.coupons.index')"
          :active="isActive(route('admin.coupons.index'), 'discounts')"
          name="Discounts"
        >
          <PhPercent weight="bold" class="size-5" :size="32" />
        </MenuItem>

        <MenuItem
          v-if="isSuperAdmin || isManager"
          :href="route('admin.blogs.index')"
          :active="isActive(route('admin.blogs.index'), 'blogs')"
          name="Blogs"
        >
          <PhArticle weight="bold" class="size-5" :size="32" />
        </MenuItem>

        <MenuItem
          v-if="isSuperAdmin || isManager"
          :active="openMenus.pages"
          href="#"
          name="Pages"
          :is_submenu="true"
          :open="openMenus.pages"
          @toggle="toggleMenu('pages')"
        >
          <PhBookOpen class="size-5" :size="32" />
          <template #submenu>
            <SubMenuItem
              v-if="isSuperAdmin"
              :href="route('admin.pages.index')"
              :active="isActive(route('admin.pages.index'), 'pages')"
              name="Static Pages"
            />

            <SubMenuItem
              v-if="isSuperAdmin"
              :href="route('admin.banners.index')"
              :active="isActive(route('admin.banners.index'), 'pages')"
              name="Banners"
            />

            <SubMenuItem
              v-if="isSuperAdmin"
              :href="route('admin.sections.index')"
              :active="isActive(route('admin.sections.index'), 'pages')"
              name="Sections"
            />
          </template>
        </MenuItem>

        <MenuItem
          v-if="isSuperAdmin || isManager"
          :active="openMenus.settings"
          href="#"
          name="Settings"
          :is_submenu="true"
          :open="openMenus.settings"
          @toggle="toggleMenu('settings')"
        >
          <PhGear class="size-5" :size="32" />
          <template #submenu>
            <SubMenuItem
              v-if="isSuperAdmin"
              :href="route('admin.site-settings.index')"
              :active="isActive(route('admin.site-settings.index'), 'settings')"
              name="General Settings"
            />

            <!-- <SubMenuItem href="#" name="Contact Details" /> -->
            <SubMenuItem v-if="isSuperAdmin" href="#" name="Payment Integration" />

            <SubMenuItem
              v-if="isSuperAdmin"
              :href="route('admin.shipping-charges.index')"
              :active="isActive(route('admin.shipping-charges.index'), 'settings')"
              name="Shipping Charges"
            />

            <SubMenuItem
              :href="route('profile.edit')"
              :active="isActive(route('profile.edit'), 'settings')"
              name="Profile & Security"
            />

            <SubMenuItem
              v-if="isSuperAdmin"
              :href="route('admin.static-options.index')"
              :active="isActive(route('admin.static-options.index'), 'settings')"
              name="Static Options"
            />
          </template>
        </MenuItem>

        <span class="mb-16"></span>
      </ul>
    </div>
  </nav>
</template>
