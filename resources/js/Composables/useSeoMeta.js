/**
 * SEO Meta Helpers
 * Helper functions for working with SEO meta data
 */

/**
 * Validate meta data
 * @param {Object} meta - Meta data object
 * @returns {Object} - Validation errors
 */
export function validateMeta(meta) {
    const errors = {}

    if (!meta.title) {
        errors.title = 'Title is required'
    } else if (meta.title.length > 70) {
        errors.title = 'Title should not exceed 70 characters'
    }

    if (meta.description && meta.description.length > 160) {
        errors.description = 'Description should not exceed 160 characters'
    }

    if (meta.structured_data) {
        try {
            if (typeof meta.structured_data === 'string') {
                JSON.parse(meta.structured_data)
            }
        } catch (e) {
            errors.structured_data = 'Invalid JSON format'
        }
    }

    return errors
}

/**
 * Calculate SEO score
 * @param {Object} meta - Meta data object
 * @returns {number} - Score from 0-100
 */
export function calculateSeoScore(meta) {
    let score = 0
    const titleLen = meta.title?.length || 0
    const descLen = meta.description?.length || 0
    
    // Title (30 points)
    if (titleLen >= 50 && titleLen <= 70) score += 30
    else if (titleLen > 0) score += 15

    // Description (30 points)
    if (descLen >= 120 && descLen <= 160) score += 30
    else if (descLen > 0) score += 15

    // Keywords (20 points)
    if (meta.keywords) {
        const keywordCount = Array.isArray(meta.keywords) 
            ? meta.keywords.length 
            : meta.keywords.split(',').filter(k => k.trim()).length
        if (keywordCount >= 3 && keywordCount <= 10) score += 20
        else if (keywordCount > 0) score += 10
    }

    // Robots (10 points)
    if (meta.robots) score += 10

    // Structured data (10 points)
    if (meta.structured_data) score += 10

    return score
}

/**
 * Get SEO grade from score
 * @param {number} score - SEO score (0-100)
 * @returns {Object} - Grade object with label and color
 */
export function getSeoGrade(score) {
    if (score >= 90) return { grade: 'A', label: 'Excellent', color: 'green' }
    if (score >= 75) return { grade: 'B', label: 'Good', color: 'blue' }
    if (score >= 60) return { grade: 'C', label: 'Fair', color: 'yellow' }
    if (score >= 40) return { grade: 'D', label: 'Poor', color: 'orange' }
    return { grade: 'F', label: 'Needs Work', color: 'red' }
}

/**
 * Format keywords as array
 * @param {string|array} keywords - Keywords string or array
 * @returns {array} - Array of keywords
 */
export function formatKeywords(keywords) {
    if (!keywords) return []
    if (Array.isArray(keywords)) return keywords
    return keywords.split(',').map(k => k.trim()).filter(Boolean)
}

/**
 * Generate WebPage schema
 * @param {Object} meta - Meta data
 * @param {string} url - Page URL
 * @param {string} imageUrl - Optional image URL
 * @returns {Object} - Schema.org WebPage object
 */
export function generateWebPageSchema(meta, url, imageUrl = null) {
    const schema = {
        "@context": "https://schema.org",
        "@type": "WebPage",
        "name": meta.title,
        "description": meta.description,
        "url": url
    }

    if (imageUrl) schema.image = imageUrl
    
    return schema
}

/**
 * Generate Article schema
 * @param {Object} meta - Meta data
 * @param {string} url - Article URL
 * @param {string} author - Author name
 * @param {string} datePublished - Published date (ISO format)
 * @param {string} imageUrl - Optional image URL
 * @returns {Object} - Schema.org Article object
 */
export function generateArticleSchema(meta, url, author, datePublished, imageUrl = null) {
    const schema = {
        "@context": "https://schema.org",
        "@type": "Article",
        "headline": meta.title,
        "description": meta.description,
        "url": url,
        "author": {
            "@type": "Person",
            "name": author
        },
        "datePublished": datePublished
    }

    if (imageUrl) schema.image = imageUrl
    if (meta.keywords) {
        schema.keywords = formatKeywords(meta.keywords).join(', ')
    }

    return schema
}

/**
 * Generate Product schema
 * @param {Object} meta - Meta data
 * @param {Object} product - Product details
 * @returns {Object} - Schema.org Product object
 */
export function generateProductSchema(meta, product) {
    return {
        "@context": "https://schema.org",
        "@type": "Product",
        "name": product.name || meta.title,
        "description": product.description || meta.description,
        "image": product.image,
        "brand": {
            "@type": "Brand",
            "name": product.brand
        },
        "offers": {
            "@type": "Offer",
            "price": product.price,
            "priceCurrency": product.currency || "USD",
            "availability": product.availability || "https://schema.org/InStock"
        }
    }
}

/**
 * Generate BreadcrumbList schema
 * @param {Array} breadcrumbs - Array of {name, url} objects
 * @returns {Object} - Schema.org BreadcrumbList object
 */
export function generateBreadcrumbSchema(breadcrumbs) {
    return {
        "@context": "https://schema.org",
        "@type": "BreadcrumbList",
        "itemListElement": breadcrumbs.map((crumb, index) => ({
            "@type": "ListItem",
            "position": index + 1,
            "name": crumb.name,
            "item": crumb.url
        }))
    }
}
