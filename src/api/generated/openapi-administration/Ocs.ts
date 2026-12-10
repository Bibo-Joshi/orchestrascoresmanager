/* eslint-disable */
/* tslint:disable */
// @ts-nocheck
/*
 * ---------------------------------------------------------------
 * ## THIS FILE WAS GENERATED VIA SWAGGER-TYPESCRIPT-API        ##
 * ##                                                           ##
 * ## AUTHOR: acacode                                           ##
 * ## SOURCE: https://github.com/acacode/swagger-typescript-api ##
 * ---------------------------------------------------------------
 */

import {
  AdminGetAvailableScoreFieldsData,
  AdminGetEditGroupsData,
  AdminPostAvailableScoreFieldsData,
  AdminPostAvailableScoreFieldsPayload,
  AdminPostEditGroupsData,
  AdminPostEditGroupsPayload,
  OCSMeta,
} from "./data-contracts";
import { HttpClient, RequestParams } from "./http-client";

export class Ocs<
  SecurityDataType = unknown,
> extends HttpClient<SecurityDataType> {
  /**
   * @description Current settings This endpoint requires admin access
   *
   * @tags admin
   * @name AdminGetEditGroups
   * @summary Get current list of groups allowed to edit scores
   * @request GET:/ocs/v2.php/apps/orchestrascoresmanager/admin/editGroups
   * @secure
   */
  adminGetEditGroups = (params: RequestParams = {}) =>
    this.request<
      AdminGetEditGroupsData,
      {
        ocs: {
          meta: OCSMeta;
          data: any;
        };
      }
    >({
      path: `/ocs/v2.php/apps/orchestrascoresmanager/admin/editGroups`,
      method: "GET",
      secure: true,
      format: "json",
      ...params,
    });
  /**
   * @description Updated settings This endpoint requires admin access This endpoint requires password confirmation
   *
   * @tags admin
   * @name AdminPostEditGroups
   * @summary Update which groups are allowed to edit scores
   * @request POST:/ocs/v2.php/apps/orchestrascoresmanager/admin/editGroups
   * @secure
   */
  adminPostEditGroups = (
    data?: AdminPostEditGroupsPayload,
    params: RequestParams = {},
  ) =>
    this.request<
      AdminPostEditGroupsData,
      {
        ocs: {
          meta: OCSMeta;
          data: any;
        };
      }
    >({
      path: `/ocs/v2.php/apps/orchestrascoresmanager/admin/editGroups`,
      method: "POST",
      body: data,
      secure: true,
      type: "application/json",
      format: "json",
      ...params,
    });
  /**
   * @description Current settings This endpoint requires admin access
   *
   * @tags admin
   * @name AdminGetAvailableScoreFields
   * @summary Get the explicitly configured availability of score fields
   * @request GET:/ocs/v2.php/apps/orchestrascoresmanager/admin/availableScoreFields
   * @secure
   */
  adminGetAvailableScoreFields = (params: RequestParams = {}) =>
    this.request<
      AdminGetAvailableScoreFieldsData,
      {
        ocs: {
          meta: OCSMeta;
          data: any;
        };
      }
    >({
      path: `/ocs/v2.php/apps/orchestrascoresmanager/admin/availableScoreFields`,
      method: "GET",
      secure: true,
      format: "json",
      ...params,
    });
  /**
   * @description Fields without an explicit setting are available by default. Updated settings This endpoint requires admin access This endpoint requires password confirmation
   *
   * @tags admin
   * @name AdminPostAvailableScoreFields
   * @summary Update the availability of score metadata fields
   * @request POST:/ocs/v2.php/apps/orchestrascoresmanager/admin/availableScoreFields
   * @secure
   */
  adminPostAvailableScoreFields = (
    data: AdminPostAvailableScoreFieldsPayload,
    params: RequestParams = {},
  ) =>
    this.request<
      AdminPostAvailableScoreFieldsData,
      {
        ocs: {
          meta: OCSMeta;
          data: any;
        };
      }
    >({
      path: `/ocs/v2.php/apps/orchestrascoresmanager/admin/availableScoreFields`,
      method: "POST",
      body: data,
      secure: true,
      type: "application/json",
      format: "json",
      ...params,
    });
}
