<template>
  <div class="seo-meta-form space-y-4">
    <!-- Title -->
    <div>
      <InputLabel for="meta_title" value="Meta Title" />
      <TextInput
        id="meta_title"
        v-model="localMeta.title"
        type="text"
        class="mt-1 block w-full"
        placeholder="Enter meta title (50-70 characters recommended)"
      />
      <p class="text-sm text-gray-500 mt-1" :class="titleLengthClass">
        {{ titleLength }}/70 characters
        <span v-if="titleStatus === 'optimal'" class="text-green-600">✓ Optimal</span>
        <span v-else-if="titleStatus === 'too-long'" class="text-orange-600"
          >⚠ Too long</span
        >
      </p>
      <InputError :message="errors.title" class="mt-2" />
    </div>

    <!-- Description -->
    <div>
      <InputLabel for="meta_description" value="Meta Description" />
      <textarea
        id="meta_description"
        v-model="localMeta.description"
        class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm"
        rows="3"
        placeholder="Enter meta description (120-160 characters recommended)"
      ></textarea>
      <p class="text-sm text-gray-500 mt-1" :class="descriptionLengthClass">
        {{ descriptionLength }}/160 characters
        <span v-if="descriptionStatus === 'optimal'" class="text-green-600"
          >✓ Optimal</span
        >
        <span v-else-if="descriptionStatus === 'too-long'" class="text-orange-600"
          >⚠ Too long</span
        >
      </p>
      <InputError :message="errors.description" class="mt-2" />
    </div>

    <!-- Keywords -->
    <div>
      <InputLabel for="meta_keywords" value="Keywords" />
      <TextInput
        id="meta_keywords"
        v-model="keywordsInput"
        type="text"
        class="mt-1 block w-full"
        placeholder="keyword1, keyword2, keyword3"
      />
      <p class="text-sm text-gray-500 mt-1">Separate keywords with commas</p>
      <InputError :message="errors.keywords" class="mt-2" />
    </div>

    <!-- Robots -->
    <div>
      <InputLabel for="meta_robots" value="Robots" />
      <select
        id="meta_robots"
        v-model="localMeta.robots"
        class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm"
      >
        <option value="">Default (index, follow)</option>
        <option value="index, follow">index, follow</option>
        <option value="noindex, follow">noindex, follow</option>
        <option value="index, nofollow">index, nofollow</option>
        <option value="noindex, nofollow">noindex, nofollow</option>
      </select>
      <InputError :message="errors.robots" class="mt-2" />
    </div>

    <!-- Structured Data (Advanced) -->
    <div v-if="enableStructuredData">
      <div class="flex items-center justify-between mb-2">
        <InputLabel for="structured_data" value="Structured Data (JSON-LD)" />
        <button
          type="button"
          @click="showStructuredData = !showStructuredData"
          class="text-sm text-blue-600 hover:text-blue-700"
        >
          {{ showStructuredData ? "Hide" : "Show" }}
        </button>
      </div>

      <div v-if="showStructuredData">
        <textarea
          id="structured_data"
          v-model="structuredDataInput"
          class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm font-mono text-sm"
          rows="6"
          placeholder='{"@context": "https://schema.org", "@type": "WebPage"}'
          @blur="validateStructuredData"
        ></textarea>
        <p class="text-sm mt-1" :class="structuredDataValidClass">
          {{ structuredDataMessage }}
        </p>
        <InputError :message="errors.structured_data" class="mt-2" />
      </div>
    </div>

    <!-- SEO Score (Optional) -->
    <div v-if="showScore" class="bg-gray-50 rounded-lg p-4 border border-gray-200">
      <div class="flex items-center justify-between">
        <div>
          <p class="text-sm font-medium text-gray-700">SEO Score</p>
          <p class="text-2xl font-bold" :class="`text-${seoGrade.color}-600`">
            {{ seoScore }}/100
          </p>
        </div>
        <div class="text-right">
          <span
            :class="`inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-${seoGrade.color}-100 text-${seoGrade.color}-800`"
          >
            Grade {{ seoGrade.grade }}
          </span>
          <p class="text-xs text-gray-500 mt-1">{{ seoGrade.label }}</p>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, watch, onMounted } from "vue";
import InputLabel from "@/Components/InputLabel.vue";
import TextInput from "@/Components/TextInput.vue";
import InputError from "@/Components/InputError.vue";

const props = defineProps({
  modelValue: {
    type: Object,
    default: () => ({
      title: "",
      keywords: "",
      description: "",
      robots: "",
      structured_data: null,
    }),
  },
  errors: {
    type: Object,
    default: () => ({}),
  },
  enableStructuredData: {
    type: Boolean,
    default: true,
  },
  showScore: {
    type: Boolean,
    default: false,
  },
});

const emit = defineEmits(["update:modelValue"]);

// Local state
const localMeta = ref({
  title: "",
  keywords: "",
  description: "",
  robots: "",
  structured_data: null,
});

const keywordsInput = ref("");
const structuredDataInput = ref("");
const showStructuredData = ref(false);
const structuredDataError = ref(false);

// Character counts
const titleLength = computed(() => localMeta.value.title?.length || 0);
const descriptionLength = computed(() => localMeta.value.description?.length || 0);

// Status indicators
const titleStatus = computed(() => {
  const len = titleLength.value;
  if (len >= 50 && len <= 70) return "optimal";
  if (len > 70) return "too-long";
  return "normal";
});

const descriptionStatus = computed(() => {
  const len = descriptionLength.value;
  if (len >= 120 && len <= 160) return "optimal";
  if (len > 160) return "too-long";
  return "normal";
});

const titleLengthClass = computed(() => {
  if (titleStatus.value === "optimal") return "text-green-600";
  if (titleStatus.value === "too-long") return "text-orange-600";
  return "";
});

const descriptionLengthClass = computed(() => {
  if (descriptionStatus.value === "optimal") return "text-green-600";
  if (descriptionStatus.value === "too-long") return "text-orange-600";
  return "";
});

// Structured data validation
const structuredDataMessage = computed(() => {
  if (!structuredDataInput.value.trim()) return "Optional JSON-LD structured data";
  if (structuredDataError.value) return "✗ Invalid JSON format";
  return "✓ Valid JSON";
});

const structuredDataValidClass = computed(() => {
  if (!structuredDataInput.value.trim()) return "text-gray-500";
  return structuredDataError.value ? "text-red-600" : "text-green-600";
});

// SEO Score calculation
const seoScore = computed(() => {
  let score = 0;

  // Title (30 points)
  if (titleStatus.value === "optimal") score += 30;
  else if (titleLength.value > 0) score += 15;

  // Description (30 points)
  if (descriptionStatus.value === "optimal") score += 30;
  else if (descriptionLength.value > 0) score += 15;

  // Keywords (20 points)
  const keywordCount = keywordsInput.value.split(",").filter((k) => k.trim()).length;
  if (keywordCount >= 3 && keywordCount <= 10) score += 20;
  else if (keywordCount > 0) score += 10;

  // Robots (10 points)
  if (localMeta.value.robots) score += 10;

  // Structured data (10 points)
  if (localMeta.value.structured_data && !structuredDataError.value) score += 10;

  return score;
});

const seoGrade = computed(() => {
  const score = seoScore.value;
  if (score >= 90) return { grade: "A", label: "Excellent", color: "green" };
  if (score >= 75) return { grade: "B", label: "Good", color: "blue" };
  if (score >= 60) return { grade: "C", label: "Fair", color: "yellow" };
  if (score >= 40) return { grade: "D", label: "Poor", color: "orange" };
  return { grade: "F", label: "Needs Work", color: "red" };
});

// Initialize from modelValue
const initializeForm = () => {
  localMeta.value = {
    title: props.modelValue.title || "",
    keywords: props.modelValue.keywords || "",
    description: props.modelValue.description || "",
    robots: props.modelValue.robots || "",
    structured_data: props.modelValue.structured_data || null,
  };

  // Handle keywords (array or string)
  keywordsInput.value = Array.isArray(localMeta.value.keywords)
    ? localMeta.value.keywords.join(", ")
    : localMeta.value.keywords || "";

  // Handle structured data
  if (localMeta.value.structured_data) {
    structuredDataInput.value = JSON.stringify(localMeta.value.structured_data, null, 2);
    showStructuredData.value = true;
  }
};

// Validate structured data
const validateStructuredData = () => {
  if (!structuredDataInput.value.trim()) {
    localMeta.value.structured_data = null;
    structuredDataError.value = false;
    return;
  }

  try {
    localMeta.value.structured_data = JSON.parse(structuredDataInput.value);
    structuredDataError.value = false;
  } catch (e) {
    structuredDataError.value = true;
  }
};

// Watch local changes and emit
watch(
  localMeta,
  (newValue) => {
    emit("update:modelValue", { ...newValue });
  },
  { deep: true }
);

watch(keywordsInput, (newValue) => {
  localMeta.value.keywords = newValue;
});

// Watch modelValue changes from parent
watch(
  () => props.modelValue,
  (newValue) => {
    if (JSON.stringify(newValue) !== JSON.stringify(localMeta.value)) {
      initializeForm();
    }
  },
  { deep: true }
);

onMounted(() => {
  initializeForm();
});
</script>
