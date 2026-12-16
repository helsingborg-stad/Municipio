# SchemaData

### Description  
The **SchemaData** feature provides a structured way to manage schema.org data within the WordPress system. It allows for the creation, modification, and utilization of schema types and properties, enhancing the structured data capabilities of the site.

## How to Utilize  

### For Administrators / Editors 
- **Administrators** can configure schema settings through the WordPress admin panel.
- **Capabilities/Permissions Required:** `manage_options`
- **Settings Location:** Each post type has a `Settings` page in its own admin menu, e.g. `Events` > `Settings`. Set the post type's schema type on the `General` tab, and its import source on the `Import` tab.
- **Post types of the theme:** Post types are added by slug under `Appearance` > `Post Types`, where each one links to its `Settings` page. The slug cannot be changed once saved. How the post type is registered, e.g. its display name, permalink and whether it is public, is set on the `Post type` tab of that page. Its admin menu is always shown, also when it is not public.
- **Taxonomies:** The taxonomies of a post type are added, changed and removed on the `Taxonomies` tab of its `Settings` page. Its slug cannot be changed once saved, but its display name can. A taxonomy can be used by several post types, and is then the same on all their pages. It is deleted when it is removed from the last one. They are stored in one list, `avabile_dynamic_taxonomies`.
- **Storage:** The settings of a post type are stored as options named `mun_post_type_{post type}_{field name}`, e.g. `mun_post_type_event_schema_type`. Read them through `PostTypeSettingsRepositoryInterface`.

### For Users  
- Users will experience improved data representation on the frontend, with enhanced SEO and better integration with search engines and other data consumers.

---

## Purpose  

### Why This Feature Exists  
- The **SchemaData** feature was implemented to solve the problem of managing structured data within WordPress. It provides a centralized way to handle schema.org data, ensuring consistency and accuracy.
- It benefits administrators by providing an easy-to-use interface for managing schema data, and end users by improving the visibility and searchability of content.

### Key Benefits  
✅ Centralizes functionality or information.  
✅ Improves the user experience by enhancing data visibility and searchability.  
✅ Reduces manual work for administrators by providing a streamlined interface for managing schema data.  

---

## Meta  

- **Author:** Helsingborg Stad
- **Initial Release Date:** August 2024, (5.8.0)