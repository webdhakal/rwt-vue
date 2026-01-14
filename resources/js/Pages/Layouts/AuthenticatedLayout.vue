<script setup>
import { computed, ref } from "vue";
import Dropdown from "@/Components/Dropdown.vue";
import DropdownLink from "@/Components/DropdownLink.vue";
import { PhBell, PhCaretDown, PhList, PhMapPin, PhSignOut, PhUser, } from "@phosphor-icons/vue";
import Flash from "@/Components/Flash.vue";
import { Link, usePage } from "@inertiajs/vue3";
import Sidebar from '@/Pages/Backend/Inc/Sidebar.vue'; // can stay static here

const open = ref(false);
const openNotification = ref(false);

const classes = computed(() => {
  if (open.value) return "toggle-sidebar";
  else return "";
});

const class1 = computed(() => {
  if (open.value) {
    return "";
  } else {
    return "hidden";
  }
});

function openSidebar() {
  open.value = !open.value;
}

function closeSidebar() {
  open.value = false;
  if (open.value) {
    return "hidden";
  } else {
    return "";
  }
}

</script>

<template>
  <div class="fixed inset-0 bg-[black]/60 z-40 lg:hidden" :class="class1" @click="closeSidebar()"></div>
  <div :class="classes"
    class="antialiased relative font-inter bg-white text-black text-sm font-normal overflow-x-hidden overflow-y-hidden vertical right-sidebar">
    <div class="main-container bg-lightwhite navbar-sticky">
      <Sidebar />
      <div class="main-content flex-1">
        <div class="border-b nav_top bg-white border-black/10 py-[15px] px-8 flex items-center justify-between">
          <div class="flex items-center gap-2">
            <button type="button" @click="openSidebar()">
              <ph-list :size="28" color="#121212" />
            </button>
            <div class="hidden sm:block">
              <nav aria-label="breadcrumb" class="w-full py-1 px-2">
                <ol class="flex space-x-3">
                  <li class="flex items-center">
                    <a :href="$page.props.front_url" target="_blank"
                      class="text-white primary-bg inline-block rounded-lg px-4 py-1">Visit
                      Website</a>
                  </li>
                  <li v-if="$slots.header" class="flex items-center space-x-1">
                    <span class="text-black/40">/</span><a class="flex items-center px-3 text-black">
                      <slot name="header" />
                    </a>
                  </li>
                </ol>
              </nav>
            </div>
          </div>
          <div class="flex items-center gap-5">
            <div class="flex items-center gap-2">
              <Dropdown width="48" class="profile">
                <template #trigger>
                  <span class="inline-flex rounded-md">
                    <button type="button"
                      class="inline-flex items-center px-3 py-2 border border-transparent text-sm leading-4 font-medium rounded-md text-gray-500 bg-white hover:text-gray-700 focus:outline-none transition ease-in-out duration-150">
                      <ph-user :size="28" class="mr-2" />
                      {{ $page.props.auth.user.name }}
                      <ph-caret-down class="ml-2 -mr-0.5 h-4 w-4" :size="32" />
                    </button>
                  </span>
                </template>

                <template #content>
                  <ul>
                    <!-- <li class="px-2 py-1">
                      <div class="flex flex-col items-center gap-1 p-2">
                        <div class="flex gap-2">
                          <ph-user :size="24" class="text-gray-700 dark:text-gray-300" />
                          <h4 class="text-xs font-medium text-gray-900 dark:text-white leading-none">
                            {{ $page.props.auth.user.name }}
                          </h4>
                        </div>

                        <span class="text-xs text-gray-500 dark:text-gray-400 break-words">
                          {{ $page.props.auth.user.email }}
                        </span>
                      </div>
                    </li> -->

                    <li class="h-px bg-black/5 block my-1"></li>
                    <li>
                      <DropdownLink :href="route('profile.edit')">
                        <ph-user class="w-4 h-4 mr-2" :size="32" color="#121212" />
                        Profile
                      </DropdownLink>
                    </li>
                    <li>
                      <DropdownLink :href="route('logout')" method="post" as="button">
                        <ph-sign-out class="w-4 h-4 mr-2" :size="32" color="#121212" />
                        Log Out
                      </DropdownLink>
                    </li>
                  </ul>
                </template>
              </Dropdown>
            </div>
          </div>
        </div>
        <div class="overflow-y-auto overflow-x-hidden">
          <div class="p-4 sm:p-7">
            <slot></slot>
          </div>
        </div>
      </div>
      <Flash />
    </div>
  </div>
</template>
