/**
 * Request Logger Utility
 *
 * Provides comprehensive HTTP request/response logging for debugging
 * connectivity and API issues in Playwright tests.
 *
 * Usage:
 *   import { RequestLogger } from './request-logger';
 *
 *   const logger = new RequestLogger({ enabled: true });
 *   logger.attachToPage(page);
 *   logger.attachToContext(context);
 */

import { Page, APIRequestContext, Request, Response } from '@playwright/test';
import * as fs from 'fs';
import * as path from 'path';

export interface RequestLogEntry {
  timestamp: string;
  type: 'request' | 'response';
  method?: string;
  url: string;
  status?: number;
  statusText?: string;
  headers?: Record<string, string>;
  body?: any;
  duration?: number;
}

export interface RequestLoggerOptions {
  enabled?: boolean;
  logToConsole?: boolean;
  logToFile?: boolean;
  logFilePath?: string;
  includeHeaders?: boolean;
  includeBody?: boolean;
  maxBodyLength?: number;
  filter?: (url: string) => boolean;
}

/**
 * Request Logger for debugging HTTP traffic
 */
export class RequestLogger {
  private options: Required<RequestLoggerOptions>;
  private logs: RequestLogEntry[] = [];
  private requestStartTimes: Map<string, number> = new Map();

  constructor(options: RequestLoggerOptions = {}) {
    const scriptDir = process.cwd();
    const defaultLogPath = path.join(scriptDir, 'test-logs', 'http-requests.log');

    this.options = {
      enabled: options.enabled ?? process.env.DEBUG === 'true',
      logToConsole: options.logToConsole ?? true,
      logToFile: options.logToFile ?? true,
      logFilePath: options.logFilePath ?? defaultLogPath,
      includeHeaders: options.includeHeaders ?? false,
      includeBody: options.includeBody ?? false,
      maxBodyLength: options.maxBodyLength ?? 1000,
      filter: options.filter ?? (() => true),
    };

    // Create log directory if it doesn't exist
    if (this.options.logToFile) {
      const logDir = path.dirname(this.options.logFilePath);
      if (!fs.existsSync(logDir)) {
        fs.mkdirSync(logDir, { recursive: true });
      }
    }
  }

  /**
   * Attach logger to a Playwright Page
   */
  attachToPage(page: Page): void {
    if (!this.options.enabled) {
      return;
    }

    page.on('request', (request) => this.handleRequest(request));
    page.on('response', (response) => this.handleResponse(response));
  }

  /**
   * Handle outgoing request
   */
  private handleRequest(request: Request): void {
    const url = request.url();

    if (!this.options.filter(url)) {
      return;
    }

    const requestId = this.getRequestId(request);
    this.requestStartTimes.set(requestId, Date.now());

    const entry: RequestLogEntry = {
      timestamp: new Date().toISOString(),
      type: 'request',
      method: request.method(),
      url: url,
    };

    if (this.options.includeHeaders) {
      entry.headers = request.headers();
    }

    if (this.options.includeBody && request.postData()) {
      const postData = request.postData();
      entry.body = this.truncateBody(postData || '');
    }

    this.logEntry(entry);
  }

  /**
   * Handle incoming response
   */
  private async handleResponse(response: Response): Promise<void> {
    const url = response.url();

    if (!this.options.filter(url)) {
      return;
    }

    const requestId = this.getRequestId(response.request());
    const startTime = this.requestStartTimes.get(requestId);
    const duration = startTime ? Date.now() - startTime : undefined;

    if (startTime) {
      this.requestStartTimes.delete(requestId);
    }

    const entry: RequestLogEntry = {
      timestamp: new Date().toISOString(),
      type: 'response',
      url: url,
      status: response.status(),
      statusText: response.statusText(),
      duration,
    };

    if (this.options.includeHeaders) {
      entry.headers = response.headers();
    }

    if (this.options.includeBody) {
      try {
        const contentType = response.headers()['content-type'] || '';

        if (contentType.includes('application/json')) {
          const body = await response.json();
          entry.body = this.truncateBody(JSON.stringify(body, null, 2));
        } else if (contentType.includes('text/')) {
          const body = await response.text();
          entry.body = this.truncateBody(body);
        }
      } catch (error) {
        // Ignore body parsing errors
      }
    }

    this.logEntry(entry);
  }

  /**
   * Get unique request ID
   */
  private getRequestId(request: Request): string {
    return `${request.method()}_${request.url()}_${Date.now()}`;
  }

  /**
   * Truncate body to max length
   */
  private truncateBody(body: string): string {
    if (body.length <= this.options.maxBodyLength) {
      return body;
    }
    return body.substring(0, this.options.maxBodyLength) + '... [truncated]';
  }

  /**
   * Log entry to console and/or file
   */
  private logEntry(entry: RequestLogEntry): void {
    this.logs.push(entry);

    if (this.options.logToConsole) {
      this.logToConsole(entry);
    }

    if (this.options.logToFile) {
      this.logToFile(entry);
    }
  }

  /**
   * Log to console with colors
   */
  private logToConsole(entry: RequestLogEntry): void {
    const colors = {
      reset: '\x1b[0m',
      cyan: '\x1b[36m',
      green: '\x1b[32m',
      yellow: '\x1b[33m',
      red: '\x1b[31m',
      gray: '\x1b[90m',
    };

    if (entry.type === 'request') {
      const arrow = '→';
      const method = entry.method || 'GET';
      console.log(
        `${colors.cyan}${arrow}${colors.reset} ${colors.gray}[${entry.timestamp}]${colors.reset} ${method} ${entry.url}`
      );

      if (entry.headers && this.options.includeHeaders) {
        console.log(`  Headers:`, entry.headers);
      }

      if (entry.body) {
        console.log(`  Body:`, entry.body);
      }
    } else {
      const arrow = '←';
      const status = entry.status || 0;
      const color = status >= 200 && status < 300 ? colors.green :
                    status >= 300 && status < 400 ? colors.yellow :
                    colors.red;

      const duration = entry.duration ? ` (${entry.duration}ms)` : '';

      console.log(
        `${color}${arrow}${colors.reset} ${colors.gray}[${entry.timestamp}]${colors.reset} ${status} ${entry.statusText}${duration} ${entry.url}`
      );

      if (entry.headers && this.options.includeHeaders) {
        console.log(`  Headers:`, entry.headers);
      }

      if (entry.body) {
        console.log(`  Body:`, entry.body);
      }
    }
  }

  /**
   * Log to file
   */
  private logToFile(entry: RequestLogEntry): void {
    try {
      const logLine = JSON.stringify(entry) + '\n';
      fs.appendFileSync(this.options.logFilePath, logLine, 'utf8');
    } catch (error) {
      console.error('Failed to write to log file:', error);
    }
  }

  /**
   * Get all logged entries
   */
  getLogs(): RequestLogEntry[] {
    return [...this.logs];
  }

  /**
   * Get requests only
   */
  getRequests(): RequestLogEntry[] {
    return this.logs.filter(entry => entry.type === 'request');
  }

  /**
   * Get responses only
   */
  getResponses(): RequestLogEntry[] {
    return this.logs.filter(entry => entry.type === 'response');
  }

  /**
   * Get failed requests (4xx, 5xx)
   */
  getFailedRequests(): RequestLogEntry[] {
    return this.logs.filter(
      entry => entry.type === 'response' && entry.status && entry.status >= 400
    );
  }

  /**
   * Clear all logs
   */
  clear(): void {
    this.logs = [];
    this.requestStartTimes.clear();
  }

  /**
   * Save logs to file
   */
  saveToFile(filePath?: string): void {
    const path = filePath || this.options.logFilePath;
    const content = JSON.stringify(this.logs, null, 2);

    const dir = require('path').dirname(path);
    if (!fs.existsSync(dir)) {
      fs.mkdirSync(dir, { recursive: true });
    }

    fs.writeFileSync(path, content, 'utf8');
  }

  /**
   * Generate summary statistics
   */
  getSummary(): {
    totalRequests: number;
    totalResponses: number;
    successfulRequests: number;
    failedRequests: number;
    averageResponseTime: number;
    requestsByMethod: Record<string, number>;
    requestsByStatus: Record<number, number>;
  } {
    const requests = this.getRequests();
    const responses = this.getResponses();

    const successfulRequests = responses.filter(
      r => r.status && r.status >= 200 && r.status < 400
    ).length;

    const failedRequests = responses.filter(
      r => r.status && r.status >= 400
    ).length;

    const responseTimes = responses
      .filter(r => r.duration !== undefined)
      .map(r => r.duration!);

    const averageResponseTime = responseTimes.length > 0
      ? responseTimes.reduce((a, b) => a + b, 0) / responseTimes.length
      : 0;

    const requestsByMethod: Record<string, number> = {};
    requests.forEach(r => {
      const method = r.method || 'UNKNOWN';
      requestsByMethod[method] = (requestsByMethod[method] || 0) + 1;
    });

    const requestsByStatus: Record<number, number> = {};
    responses.forEach(r => {
      if (r.status) {
        requestsByStatus[r.status] = (requestsByStatus[r.status] || 0) + 1;
      }
    });

    return {
      totalRequests: requests.length,
      totalResponses: responses.length,
      successfulRequests,
      failedRequests,
      averageResponseTime,
      requestsByMethod,
      requestsByStatus,
    };
  }

  /**
   * Print summary to console
   */
  printSummary(): void {
    const summary = this.getSummary();

    console.log('\n=== Request Logger Summary ===');
    console.log(`Total Requests:  ${summary.totalRequests}`);
    console.log(`Total Responses: ${summary.totalResponses}`);
    console.log(`Successful:      ${summary.successfulRequests}`);
    console.log(`Failed:          ${summary.failedRequests}`);
    console.log(`Avg Response:    ${summary.averageResponseTime.toFixed(2)}ms`);

    console.log('\nRequests by Method:');
    Object.entries(summary.requestsByMethod).forEach(([method, count]) => {
      console.log(`  ${method}: ${count}`);
    });

    console.log('\nResponses by Status:');
    Object.entries(summary.requestsByStatus).forEach(([status, count]) => {
      console.log(`  ${status}: ${count}`);
    });

    console.log('');
  }
}

/**
 * Create a Magento API-specific filter
 */
export function magentoApiFilter(url: string): boolean {
  return url.includes('/rest/') || url.includes('/graphql');
}

/**
 * Create a simple request logger for quick debugging
 */
export function createSimpleLogger(page: Page): RequestLogger {
  const logger = new RequestLogger({
    enabled: true,
    logToConsole: true,
    logToFile: true,
    includeHeaders: false,
    includeBody: false,
  });

  logger.attachToPage(page);
  return logger;
}

/**
 * Create a detailed request logger for deep debugging
 */
export function createDetailedLogger(page: Page): RequestLogger {
  const logger = new RequestLogger({
    enabled: true,
    logToConsole: true,
    logToFile: true,
    includeHeaders: true,
    includeBody: true,
    maxBodyLength: 5000,
  });

  logger.attachToPage(page);
  return logger;
}
