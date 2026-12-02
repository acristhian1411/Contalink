import axios from 'axios';

export async function fetchPermissionsForRole(roleId) {
    const { data } = await axios.get(`/permissions/${roleId}/roles`, { params: { per_page: 100 } });
    return {
      assigned: data.data,
    };
  }

  export async function fetchPermissionsNotContainRole(roleId) {
    const { data } = await axios.get(`/permissions/not-in-role/${roleId}`, { params: { per_page: 100 } });
    return {
      unassigned: data.data,
    };
  }

  export async function assignPermissionsToRole(roleId, permissions) {
    const { data } = await axios.post(`/roles/${roleId}/permissions`, { permissions });
    return data;
  }

  export async function removePermissionsFromRole(roleId, permissions) {
    const { data } = await axios.delete(`/roles/${roleId}/permissions`, { data: { permissions } });
    return data;
  }
