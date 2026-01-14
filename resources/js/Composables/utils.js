import { computed } from "vue";
import { usePage } from "@inertiajs/vue3";

export function usePagePayload() {
  const page = usePage(); // keep whole reactive object

  const data = computed(() => {
    return page.props.page?.payload?.data ?? page.props.page?.payload ?? [];
  });

  const pagination = computed(() => ({
    links: page.props.page?.payload?.links ?? {
      first: null,
      last: null,
      prev: null,
      next: null,
    },
    meta: page.props.page?.payload?.meta ?? {
      current_page: 1,
      from: null,
      to: null,
      last_page: 1,
      per_page: 15,
      total: 0,
      path: "",
      links: [],
    },
  }));

  const compact = computed(() => page.props.page?.compact);

  return {
    data,
    compact,
    pagination,
  };
}

export function getNested(obj, path) {
  return path.split(".").reduce((o, k) => (o ? o[k] : null), obj);
}

export function setNested(obj, path, value) {
  const keys = path.split(".");
  const last = keys.pop();
  const target = keys.reduce((o, k) => {
    if (!o[k]) o[k] = {};
    return o[k];
  }, obj);

  target[last] = value;
}

export function createProxy(path) {
  return computed({
    get() {
      return getNested(form, path);
    },
    set(value) {
      setNested(form, path, value);
    },
  });
}

export function getValue(key) {
  return key.split(".").reduce((obj, k) => obj?.[k], form);
}

export function setValue(key, value) {
  const parts = key.split(".");
  let target = form;

  while (parts.length > 1) {
    const part = parts.shift();
    target = target[part];
  }

  target[parts[0]] = value;
}

export function getImageUrl(image) {
  image = image instanceof File ? image.url : image;
  if (typeof image === "string") {
    return image;
  }
  if (!image) {
    return "#";
  }

  return URL.createObjectURL(image);
}
